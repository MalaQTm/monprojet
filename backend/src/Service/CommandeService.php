<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\Facture;
use App\Entity\Livraison;
use App\Entity\Notification;
use App\Entity\Paiement;
use App\Entity\Utilisateur;
use App\Exception\OperationRefuseeException;
use App\Repository\CommandeRepository;
use App\Repository\FactureRepository;
use App\Repository\LivraisonRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Cycle de vie des commandes fournisseurs :
 *  gestionnaire : création → (annulation) → réception (entrées de stock + facture) → paiements
 *  fournisseur  : confirmation → préparation → expédition (ou refus)
 */
class CommandeService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CommandeRepository $commandes,
        private readonly FactureRepository $factures,
        private readonly LivraisonRepository $livraisons,
        private readonly StockService $stock,
        private readonly NotificationService $notifications,
        private readonly EmailCommandeService $emails,
        private readonly TransactionService $transaction,
    ) {
    }

    /** @return int nombre de comptes fournisseur qui ont reçu la notification de la nouvelle commande */
    public function creer(Commande $commande, Utilisateur $auteur): int
    {
        if (!$commande->getFournisseur()?->isActif()) {
            throw new OperationRefuseeException('Impossible de commander auprès d\'un fournisseur désactivé.');
        }
        $produitsVus = [];
        foreach ($commande->getLignes() as $ligne) {
            $id = $ligne->getProduit()?->getId();
            if (isset($produitsVus[$id])) {
                throw new OperationRefuseeException(sprintf('Le produit « %s » apparaît plusieurs fois : regroupez les quantités sur une seule ligne.', $ligne->getProduit()->getNom()));
            }
            $produitsVus[$id] = true;
        }

        $comptesNotifies = 0;
        $this->transaction->executer(function () use ($commande, $auteur, &$comptesNotifies): void {
            $commande->setReference($this->commandes->prochaineReference())
                ->setUtilisateur($auteur)
                ->setStatut(Commande::STATUT_EN_ATTENTE);
            $commande->recalculerMontant();
            $commande->setLivraison((new Livraison())->setStatut(Livraison::STATUT_EN_ATTENTE));
            $this->em->persist($commande);
            $this->em->flush();

            $comptesNotifies = $this->notifications->notifierFournisseur(
                $commande->getFournisseur(),
                'Nouvelle commande '.$commande->getReference(),
                sprintf('TechnoPlus vous a adressé une commande de %d article(s) pour un montant de %s DH HT.', $commande->getNombreArticles(), number_format((float) $commande->getMontantTotal(), 2, ',', ' ')),
                Notification::TYPE_COMMANDE,
                '/espace-fournisseur/commandes/'.$commande->getId(),
            );
        });

        return $comptesNotifies;
    }

    public function annuler(Commande $commande, Utilisateur $auteur, ?string $motif = null): void
    {
        if (!$commande->isAnnulable()) {
            throw new OperationRefuseeException('Cette commande ne peut plus être annulée (déjà expédiée, livrée ou annulée).');
        }
        $commande->setStatut(Commande::STATUT_ANNULEE);
        $commande->getLivraison()?->setStatut(Livraison::STATUT_ANNULEE)->setCommentaire($motif);
        $this->notifications->notifierFournisseur(
            $commande->getFournisseur(),
            'Commande '.$commande->getReference().' annulée',
            'TechnoPlus a annulé cette commande.'.($motif ? ' Motif : '.$motif : ''),
            Notification::TYPE_COMMANDE,
            '/espace-fournisseur/commandes/'.$commande->getId(),
        );
        $this->em->flush();
    }

    /** Action du fournisseur : en_attente → confirmee. */
    public function confirmer(Commande $commande): void
    {
        $this->changerStatutFournisseur($commande, [Commande::STATUT_EN_ATTENTE], Commande::STATUT_CONFIRMEE, 'a confirmé la commande');
    }

    /** Action du fournisseur : confirmee → en_preparation. */
    public function preparer(Commande $commande): void
    {
        $this->changerStatutFournisseur($commande, [Commande::STATUT_CONFIRMEE], Commande::STATUT_EN_PREPARATION, 'a commencé la préparation de la commande');
    }

    /** Action du fournisseur : refus d'une commande non encore confirmée. */
    public function refuser(Commande $commande, ?string $motif): void
    {
        $this->changerStatutFournisseur($commande, [Commande::STATUT_EN_ATTENTE], Commande::STATUT_ANNULEE, 'a refusé la commande'.($motif ? ' (motif : '.$motif.')' : ''));
        $commande->getLivraison()?->setStatut(Livraison::STATUT_ANNULEE)->setCommentaire($motif);
        $this->em->flush();
    }

    /** Action du fournisseur : confirmation de l'expédition avec une date de livraison prévue. */
    public function expedier(Commande $commande, \DateTimeImmutable $datePrevue, ?string $commentaire): void
    {
        if ($datePrevue < new \DateTimeImmutable('today')) {
            throw new OperationRefuseeException('La date de livraison prévue ne peut pas être dans le passé.');
        }
        $livraison = $commande->getLivraison() ?? new Livraison();
        $livraison->setDatePrevue($datePrevue)->setStatut(Livraison::STATUT_EN_COURS)->setCommentaire($commentaire);
        if ($commande->getLivraison() === null) {
            $commande->setLivraison($livraison);
            $this->em->persist($livraison);
        }
        $this->changerStatutFournisseur(
            $commande,
            [Commande::STATUT_CONFIRMEE, Commande::STATUT_EN_PREPARATION],
            Commande::STATUT_EXPEDIEE,
            sprintf('a expédié la commande (livraison prévue le %s)', $datePrevue->format('d/m/Y')),
        );
    }

    /**
     * Réception par TechnoPlus : chaque ligne génère une entrée de stock, la livraison est clôturée
     * et la facture fournisseur est générée — le tout dans une seule transaction.
     */
    public function receptionner(Commande $commande, Utilisateur $auteur): Facture
    {
        if (!$commande->isReceptionnable()) {
            throw new OperationRefuseeException('Seule une commande expédiée par le fournisseur peut être réceptionnée.');
        }

        return $this->transaction->executer(function () use ($commande, $auteur): Facture {
            foreach ($commande->getLignes() as $ligne) {
                $this->stock->enregistrerEntree(
                    $ligne->getProduit(),
                    (int) $ligne->getQuantite(),
                    $auteur,
                    $commande->getFournisseur(),
                    new \DateTimeImmutable(),
                    'Réception fournisseur',
                    'Réception de la commande '.$commande->getReference(),
                    $commande,
                );
            }

            $commande->setStatut(Commande::STATUT_LIVREE);
            $commande->getLivraison()?->setStatut(Livraison::STATUT_LIVREE)->setDateLivraison(new \DateTimeImmutable());

            $facture = (new Facture())
                ->setCommande($commande)
                ->setNumeroFacture($this->factures->prochainNumero());
            $facture->calculerMontants((float) $commande->getMontantTotal());
            $commande->getFactures()->add($facture);
            $this->em->persist($facture);

            $this->notifications->notifierFournisseur(
                $commande->getFournisseur(),
                'Commande '.$commande->getReference().' réceptionnée',
                sprintf('La livraison a été réceptionnée. Facture %s générée : %s DH TTC.', $facture->getNumeroFacture(), number_format((float) $facture->getMontantTtc(), 2, ',', ' ')),
                Notification::TYPE_COMMANDE,
                '/espace-fournisseur/factures',
            );

            return $facture;
        });
    }

    /**
     * @param bool $envoyerEmail false pour le chargement des données de démonstration (aucun e-mail réel)
     *
     * @return string|null avertissement si l'e-mail du fournisseur à l'administrateur n'a pas pu partir
     */
    public function enregistrerPaiement(Commande $commande, Paiement $paiement, bool $envoyerEmail = true): ?string
    {
        $facture = $commande->getFacture();
        if ($commande->getStatut() !== Commande::STATUT_LIVREE || $facture === null) {
            throw new OperationRefuseeException('Un paiement ne peut être enregistré que pour une commande livrée et facturée.');
        }
        $montant = round((float) $paiement->getMontant(), 2);
        $reste = $commande->getResteAPayer();
        if ($montant <= 0 || $montant > $reste) {
            throw new OperationRefuseeException(sprintf('Le montant doit être compris entre 0,01 et %s DH (reste à payer).', number_format($reste, 2, ',', ' ')));
        }

        $this->transaction->executer(function () use ($commande, $paiement, $facture, $montant, $reste): void {
            $paiement->setCommande($commande)->setFournisseur($commande->getFournisseur());
            $commande->getPaiements()->add($paiement);
            $this->em->persist($paiement);
            $facture->setStatut(abs($reste - $montant) < 0.01 ? Facture::STATUT_PAYEE : Facture::STATUT_PARTIELLE);

            $this->notifications->notifierFournisseur(
                $commande->getFournisseur(),
                'Paiement reçu',
                sprintf('Paiement de %s DH enregistré (%s) pour la facture %s.', number_format($montant, 2, ',', ' '), $paiement->getModeLibelle(), $facture->getNumeroFacture()),
                Notification::TYPE_PAIEMENT,
                '/espace-fournisseur/paiements',
            );
        });

        // Après l'enregistrement : le fournisseur confirme la réception du paiement à l'administrateur par e-mail.
        return $envoyerEmail ? $this->emails->confirmerPaiementAuAdministrateur($commande, $paiement) : null;
    }

    /**
     * L'administrateur envoie un message au fournisseur au sujet d'une commande en cours (en retard ou non).
     * Le message est toujours enregistré dans les notifications de l'espace fournisseur ; il part aussi par e-mail
     * si la boîte Gmail est configurée.
     *
     * @return string|null avertissement si l'e-mail n'a pas pu partir (le message reste enregistré), sinon null
     */
    public function relancerFournisseur(Commande $commande, ?Utilisateur $auteur = null, ?string $message = null, bool $exigerEmail = false): ?string
    {
        if (!$this->estRelancable($commande)) {
            throw new OperationRefuseeException('Cette commande est déjà clôturée : le fournisseur ne peut plus être relancé.');
        }

        $avertissement = null;
        try {
            $this->emails->relancerFournisseur($commande, $auteur, $message);
        } catch (OperationRefuseeException $e) {
            if ($exigerEmail) {
                throw $e; // relance automatique : rien n'est enregistré si l'e-mail ne part pas
            }
            $avertissement = $e->getMessage();
        }

        $datePrevue = $commande->getLivraison()?->getDatePrevue();
        $texte = $message !== null && trim($message) !== ''
            ? trim($message)
            : ($datePrevue !== null
                ? sprintf('TechnoPlus vous demande l’état de la commande %s, dont la livraison est prévue le %s.', $commande->getReference(), $datePrevue->format('d/m/Y'))
                : sprintf('TechnoPlus vous demande l’état de la commande %s et une date de livraison estimée.', $commande->getReference()));

        $destinataires = 0;
        $this->transaction->executer(function () use ($commande, $texte, &$destinataires): void {
            $destinataires = $this->notifications->notifierFournisseur(
                $commande->getFournisseur(),
                'Relance : commande '.$commande->getReference(),
                $texte,
                Notification::TYPE_COMMANDE,
                '/espace-fournisseur/commandes/'.$commande->getId(),
            );
        });

        if ($destinataires === 0 && $avertissement !== null) {
            // Ni e-mail ni compte fournisseur : le message n'a atteint personne.
            throw new OperationRefuseeException($avertissement.' De plus, ce fournisseur n’a pas de compte actif pour recevoir le message dans l’application (Fournisseurs → créer son compte).');
        }

        return $avertissement;
    }

    /**
     * Relance automatique (une seule fois) de chaque commande en retard.
     *
     * @return array{0: int, 1: string[]} nombre de relances envoyées et erreurs rencontrées
     */
    public function relancerAutomatiquementEnRetard(): array
    {
        $nombreRelances = 0;
        $erreurs = [];

        foreach ($this->livraisons->findEnRetardPourRelanceAutomatique() as $livraison) {
            $commande = $livraison->getCommande();
            if ($commande === null || !$this->estEnRetard($commande)) {
                continue;
            }
            try {
                $this->relancerFournisseur($commande, null, null, true);
            } catch (OperationRefuseeException $e) {
                $erreurs[] = $commande->getReference().' : '.$e->getMessage();
                continue;
            }
            $livraison->setDateRelanceAutomatiqueEnvoyeeLe(new \DateTimeImmutable());
            $this->em->flush();
            ++$nombreRelances;
        }

        return [$nombreRelances, $erreurs];
    }

    /** Une commande peut être relancée tant qu'elle n'est ni clôturée ni livrée / annulée côté livraison. */
    private function estRelancable(Commande $commande): bool
    {
        return !$commande->isCloturee()
            && !in_array($commande->getLivraison()?->getStatut(), [Livraison::STATUT_LIVREE, Livraison::STATUT_ANNULEE], true);
    }

    private function estEnRetard(Commande $commande): bool
    {
        $livraison = $commande->getLivraison();

        return $commande->isEnRetard()
            && !in_array($livraison?->getStatut(), [Livraison::STATUT_LIVREE, Livraison::STATUT_ANNULEE], true);
    }

    /** @param string[] $statutsAutorises */
    private function changerStatutFournisseur(Commande $commande, array $statutsAutorises, string $nouveauStatut, string $action): void
    {
        if (!in_array($commande->getStatut(), $statutsAutorises, true)) {
            throw new OperationRefuseeException(sprintf('Action impossible : la commande est actuellement « %s ».', $commande->getStatutLibelle()));
        }
        $commande->setStatut($nouveauStatut);
        $this->notifications->notifierEquipeStock(
            'Commande '.$commande->getReference(),
            sprintf('%s %s.', $commande->getFournisseur()->getNomEntreprise(), $action),
            Notification::TYPE_COMMANDE,
            '/commandes/'.$commande->getId(),
        );
        $this->em->flush();
    }
}

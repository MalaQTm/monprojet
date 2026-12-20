<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\Fournisseur;
use App\Entity\Mouvement;
use App\Entity\Produit;
use App\Entity\Utilisateur;
use App\Exception\OperationRefuseeException;
use App\Repository\ProduitRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Cœur métier de la gestion de stock : entrées et sorties.
 *
 * Chaque opération est exécutée dans une transaction (COMMIT / ROLLBACK) avec un verrou
 * sur la ligne du produit, afin que le mouvement et la mise à jour du stock restent cohérents
 * même si deux utilisateurs travaillent en même temps.
 */
class StockService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProduitRepository $produits,
        private readonly NotificationService $notifications,
        private readonly TransactionService $transaction,
    ) {
    }

    /**
     * Enregistre une entrée de stock (4.5, RG05, RG10, RG11, RG12).
     */
    public function enregistrerEntree(
        Produit $produit,
        int $quantite,
        Utilisateur $utilisateur,
        ?Fournisseur $fournisseur = null,
        ?\DateTimeImmutable $date = null,
        ?string $motif = null,
        ?string $commentaire = null,
        ?Commande $commande = null,
    ): Mouvement {
        $this->verifierQuantite($quantite);

        return $this->transaction->executer(function () use ($produit, $quantite, $utilisateur, $fournisseur, $date, $motif, $commentaire, $commande): Mouvement {
            $this->produits->verrouiller($produit);
            $this->verifierProduitActif($produit);

            $stockAvant = (int) $produit->getQuantite();
            $produit->augmenterStock($quantite);

            $mouvement = $this->creerMouvement(Mouvement::TYPE_ENTREE, $produit, $quantite, $stockAvant, $utilisateur, $date, $motif ?? 'Réception fournisseur', $commentaire)
                ->setFournisseur($fournisseur)
                ->setCommande($commande);
            $this->em->persist($mouvement);
            $this->em->flush();

            return $mouvement;
        });
    }

    /**
     * Enregistre une sortie de stock (4.6, RG06, RG07, RG08, RG10, RG11, RG12).
     */
    public function enregistrerSortie(
        Produit $produit,
        int $quantite,
        Utilisateur $utilisateur,
        string $motif,
        ?\DateTimeImmutable $date = null,
        ?string $commentaire = null,
    ): Mouvement {
        $this->verifierQuantite($quantite);

        return $this->transaction->executer(function () use ($produit, $quantite, $utilisateur, $motif, $date, $commentaire): Mouvement {
            // Le stock est relu sous verrou : la vérification se fait sur la valeur réelle en base.
            $this->produits->verrouiller($produit);
            $this->verifierProduitActif($produit);

            $stockAvant = (int) $produit->getQuantite();
            if ($quantite > $stockAvant) {
                throw new OperationRefuseeException(sprintf(
                    'Sortie refusée : la quantité demandée (%d) dépasse le stock disponible (%d) pour « %s ».',
                    $quantite,
                    $stockAvant,
                    $produit->getNom(),
                ));
            }

            $etaitEnAlerte = $produit->isEnAlerte();
            $produit->diminuerStock($quantite);

            $mouvement = $this->creerMouvement(Mouvement::TYPE_SORTIE, $produit, $quantite, $stockAvant, $utilisateur, $date, $motif, $commentaire);
            $this->em->persist($mouvement);

            // Notification uniquement au franchissement du seuil (évite les doublons).
            if ((!$etaitEnAlerte && $produit->isEnAlerte()) || $produit->isEnRupture()) {
                $this->notifications->alerteStockFaible($produit);
            }

            $this->em->flush();

            return $mouvement;
        });
    }

    private function creerMouvement(string $type, Produit $produit, int $quantite, int $stockAvant, Utilisateur $utilisateur, ?\DateTimeImmutable $date, ?string $motif, ?string $commentaire): Mouvement
    {
        return (new Mouvement())
            ->setType($type)
            ->setProduit($produit)
            ->setQuantite($quantite)
            ->setStockAvant($stockAvant)
            ->setStockApres((int) $produit->getQuantite())
            ->setUtilisateur($utilisateur)
            ->setDateMouvement($this->normaliserDate($date))
            ->setMotif($motif)
            ->setCommentaire($commentaire);
    }

    /** RG12 : quantité entière strictement positive. */
    private function verifierQuantite(int $quantite): void
    {
        if ($quantite <= 0) {
            throw new OperationRefuseeException('La quantité doit être un nombre entier strictement positif.');
        }
    }

    private function verifierProduitActif(Produit $produit): void
    {
        if (!$produit->isActif()) {
            throw new OperationRefuseeException(sprintf('Le produit « %s » est désactivé : aucun mouvement n\'est possible.', $produit->getNom()));
        }
    }

    /** La date saisie est conservée avec l'heure actuelle ; une date future est refusée. */
    private function normaliserDate(?\DateTimeImmutable $date): \DateTimeImmutable
    {
        $maintenant = new \DateTimeImmutable();
        if ($date === null) {
            return $maintenant;
        }
        if ($date->format('Y-m-d') > $maintenant->format('Y-m-d')) {
            throw new OperationRefuseeException('La date du mouvement ne peut pas être dans le futur.');
        }

        return $date->setTime((int) $maintenant->format('H'), (int) $maintenant->format('i'), (int) $maintenant->format('s'));
    }
}

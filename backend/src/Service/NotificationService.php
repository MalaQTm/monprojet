<?php

namespace App\Service;

use App\Entity\Fournisseur;
use App\Entity\Notification;
use App\Entity\Produit;
use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Création des notifications internes (le flush est laissé à l'appelant).
 */
class NotificationService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UtilisateurRepository $utilisateurs,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function notifier(Utilisateur $destinataire, string $titre, string $message, string $type = Notification::TYPE_INFO, ?string $lien = null): void
    {
        $notification = (new Notification())
            ->setUtilisateur($destinataire)
            ->setTitre($titre)
            ->setMessage($message)
            ->setType($type)
            ->setLien($lien);
        $this->em->persist($notification);
    }

    /** Notifie tous les administrateurs et gestionnaires actifs. */
    public function notifierEquipeStock(string $titre, string $message, string $type = Notification::TYPE_INFO, ?string $lien = null, ?Utilisateur $saufUtilisateur = null): void
    {
        foreach ($this->utilisateurs->findActifsParRoles([Utilisateur::ROLE_ADMINISTRATEUR, Utilisateur::ROLE_GESTIONNAIRE]) as $utilisateur) {
            if ($saufUtilisateur !== null && $utilisateur->getId() === $saufUtilisateur->getId()) {
                continue;
            }
            $this->notifier($utilisateur, $titre, $message, $type, $lien);
        }
    }

    /** Notifie tous les comptes actifs rattachés à un fournisseur. */
    public function notifierFournisseur(Fournisseur $fournisseur, string $titre, string $message, string $type = Notification::TYPE_COMMANDE, ?string $lien = null): void
    {
        foreach ($this->utilisateurs->findComptesActifsDuFournisseur($fournisseur) as $compte) {
            $this->notifier($compte, $titre, $message, $type, $lien);
        }
    }

    /** RG09 : alerte lorsque le stock passe sous le seuil. */
    public function alerteStockFaible(Produit $produit): void
    {
        $titre = $produit->isEnRupture() ? 'Rupture de stock' : 'Stock faible';
        $message = sprintf(
            '%s (%s) : %d unité(s) restante(s) pour un seuil de %d.',
            $produit->getNom(),
            $produit->getReference(),
            $produit->getQuantite(),
            $produit->getSeuilAlerte(),
        );
        $this->notifierEquipeStock($titre, $message, Notification::TYPE_ALERTE, $this->urlGenerator->generate('app_alertes'));
    }
}

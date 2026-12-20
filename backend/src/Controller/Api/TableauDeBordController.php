<?php

namespace App\Controller\Api;

use App\Entity\Commande;
use App\Entity\Mouvement;
use App\Entity\Paiement;
use App\Entity\Produit;
use App\Entity\Utilisateur;
use App\Repository\CategorieRepository;
use App\Repository\CommandeRepository;
use App\Repository\FournisseurRepository;
use App\Repository\MouvementRepository;
use App\Repository\ProduitRepository;
use App\Repository\UtilisateurRepository;
use App\Service\RapportExcelService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Tableau de bord (4.9), alertes (4.7) et listes de référence des formulaires.
 */
#[IsGranted('ROLE_GESTIONNAIRE')]
class TableauDeBordController extends AbstractApiController
{
    #[Route('/api/tableau-de-bord', name: 'api_tableau_de_bord', methods: ['GET'])]
    public function tableauDeBord(
        ProduitRepository $produits,
        CategorieRepository $categories,
        FournisseurRepository $fournisseurs,
        MouvementRepository $mouvements,
        CommandeRepository $commandes,
    ): JsonResponse {
        $n = $this->normaliseur();
        $debutMois = new \DateTimeImmutable('first day of this month 00:00');
        $parStatut = $commandes->compterParStatut();

        return $this->json([
            'indicateurs' => [
                'produits' => $produits->countActifs(),
                'categories' => $categories->count([]),
                'fournisseurs' => $fournisseurs->count(['actif' => true]),
                'alertes' => $produits->countEnAlerte(),
                'ruptures' => $produits->countEnRupture(),
                'valeurStock' => round($produits->valeurTotaleStock(), 2),
                'quantiteTotale' => $produits->quantiteTotale(),
                'mouvementsJour' => $mouvements->countAujourdhui(),
                'totauxMois' => $mouvements->totauxPeriode($debutMois, new \DateTimeImmutable()),
                'commandesEnCours' => $parStatut[Commande::STATUT_EN_ATTENTE] + $parStatut[Commande::STATUT_CONFIRMEE] + $parStatut[Commande::STATUT_EN_PREPARATION],
                'commandesAReceptionner' => $parStatut[Commande::STATUT_EXPEDIEE],
            ],
            'derniersMouvements' => array_map($n->mouvement(...), $mouvements->findDerniers(8)),
            'produitsAlerte' => array_map($n->produit(...), $produits->findEnAlerte(5)),
            'statistiquesQuotidiennes' => $mouvements->statistiquesQuotidiennes(14),
            'stockParCategorie' => array_map(static fn (array $l) => ['categorie' => $l['categorie'], 'quantite' => (int) $l['quantite']], $produits->stockParCategorie()),
        ]);
    }

    #[Route('/api/alertes', name: 'api_alertes', methods: ['GET'])]
    public function alertes(ProduitRepository $produits): JsonResponse
    {
        $alertes = $produits->findEnAlerte();

        return $this->json([
            'elements' => array_map($this->normaliseur()->produit(...), $alertes),
            'ruptures' => count(array_filter($alertes, static fn (Produit $p) => $p->isEnRupture())),
        ]);
    }

    /** Listes de choix utilisées par les formulaires et les filtres du frontend. */
    #[Route('/api/referentiels', name: 'api_referentiels', methods: ['GET'])]
    public function referentiels(
        CategorieRepository $categories,
        FournisseurRepository $fournisseurs,
        ProduitRepository $produits,
        UtilisateurRepository $utilisateurs,
    ): JsonResponse {
        $produit = static fn (Produit $p) => [
            'id' => $p->getId(),
            'reference' => $p->getReference(),
            'nom' => $p->getNom(),
            'quantite' => $p->getQuantite(),
            'seuilAlerte' => $p->getSeuilAlerte(),
            'prixAchat' => round((float) $p->getPrixAchat(), 2),
            'fournisseurId' => $p->getFournisseur()?->getId(),
            'actif' => $p->isActif(),
        ];

        return $this->json([
            'categories' => array_map(static fn ($c) => ['id' => $c->getId(), 'nom' => $c->getNom()], $categories->findBy([], ['nom' => 'ASC'])),
            'fournisseurs' => array_map(static fn ($f) => ['id' => $f->getId(), 'nomEntreprise' => $f->getNomEntreprise(), 'actif' => $f->isActif()], $fournisseurs->findBy([], ['nomEntreprise' => 'ASC'])),
            'produits' => array_map($produit, $produits->findBy([], ['nom' => 'ASC'])),
            'utilisateurs' => array_map(static fn (Utilisateur $u) => ['id' => $u->getId(), 'nom' => $u->getNom()], $utilisateurs->findActifsParRoles([Utilisateur::ROLE_ADMINISTRATEUR, Utilisateur::ROLE_GESTIONNAIRE])),
            'motifsEntree' => array_values(Mouvement::MOTIFS_ENTREE),
            'motifsSortie' => array_values(Mouvement::MOTIFS_SORTIE),
            'statutsCommande' => Commande::STATUTS,
            'modesPaiement' => Paiement::MODES,
            'roles' => Utilisateur::ROLES,
            'typesRapport' => RapportExcelService::TYPES,
            'typesAvecPeriode' => RapportExcelService::TYPES_AVEC_PERIODE,
        ]);
    }
}

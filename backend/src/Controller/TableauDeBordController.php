<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Repository\CategorieRepository;
use App\Repository\CommandeRepository;
use App\Repository\FournisseurRepository;
use App\Repository\MouvementRepository;
use App\Repository\ProduitRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Tableau de bord (4.9) et redirection d'accueil selon le rôle.
 */
class TableauDeBordController extends AbstractAppController
{
    #[Route('/', name: 'app_accueil', methods: ['GET'])]
    public function accueil(): Response
    {
        if ($this->isGranted('ROLE_FOURNISSEUR')) {
            return $this->redirectToRoute('app_espace_fournisseur');
        }

        return $this->redirectToRoute('app_tableau_de_bord');
    }

    #[Route('/tableau-de-bord', name: 'app_tableau_de_bord', methods: ['GET'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function index(
        ProduitRepository $produits,
        CategorieRepository $categories,
        FournisseurRepository $fournisseurs,
        MouvementRepository $mouvements,
        CommandeRepository $commandes,
    ): Response {
        $debutMois = new \DateTimeImmutable('first day of this month 00:00');
        $commandesParStatut = $commandes->compterParStatut();

        return $this->render('tableau_de_bord/index.html.twig', [
            'nb_produits' => $produits->countActifs(),
            'nb_categories' => $categories->count([]),
            'nb_fournisseurs' => $fournisseurs->count(['actif' => true]),
            'nb_alertes' => $produits->countEnAlerte(),
            'nb_ruptures' => $produits->countEnRupture(),
            'valeur_stock' => $produits->valeurTotaleStock(),
            'quantite_totale' => $produits->quantiteTotale(),
            'mouvements_jour' => $mouvements->countAujourdhui(),
            'totaux_mois' => $mouvements->totauxPeriode($debutMois, new \DateTimeImmutable()),
            'derniers_mouvements' => $mouvements->findDerniers(8),
            'produits_alerte' => $produits->findEnAlerte(5),
            'stats_quotidiennes' => $mouvements->statistiquesQuotidiennes(14),
            'stock_par_categorie' => $produits->stockParCategorie(),
            'commandes_en_cours' => $commandesParStatut[Commande::STATUT_EN_ATTENTE] + $commandesParStatut[Commande::STATUT_CONFIRMEE] + $commandesParStatut[Commande::STATUT_EN_PREPARATION],
            'commandes_a_receptionner' => $commandesParStatut[Commande::STATUT_EXPEDIEE],
        ]);
    }
}

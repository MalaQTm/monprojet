<?php

namespace App\Controller;

use App\Dto\MouvementStockDto;
use App\Entity\Mouvement;
use App\Exception\OperationRefuseeException;
use App\Form\MouvementStockType;
use App\Pagination\Pagination;
use App\Repository\ProduitRepository;
use App\Repository\MouvementRepository;
use App\Repository\UtilisateurRepository;
use App\Service\StockService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Entrées (4.5), sorties (4.6) et historique (4.8) des mouvements de stock.
 */
#[Route('/mouvements')]
#[IsGranted('ROLE_GESTIONNAIRE')]
class MouvementController extends AbstractAppController
{
    public function __construct(private readonly StockService $stock)
    {
    }

    #[Route('/entree', name: 'app_mouvement_entree', methods: ['GET', 'POST'])]
    public function entree(Request $request, ProduitRepository $produits): Response
    {
        return $this->traiterMouvement($request, $produits, Mouvement::TYPE_ENTREE);
    }

    #[Route('/sortie', name: 'app_mouvement_sortie', methods: ['GET', 'POST'])]
    public function sortie(Request $request, ProduitRepository $produits): Response
    {
        return $this->traiterMouvement($request, $produits, Mouvement::TYPE_SORTIE);
    }

    #[Route('', name: 'app_mouvement_index', methods: ['GET'])]
    public function historique(Request $request, MouvementRepository $mouvements, ProduitRepository $produits, UtilisateurRepository $utilisateurs): Response
    {
        $produit = $request->query->get('produit') ? $produits->find($this->entierPositif($request->query->get('produit'), 0)) : null;
        $utilisateur = $request->query->get('utilisateur') ? $utilisateurs->find($this->entierPositif($request->query->get('utilisateur'), 0)) : null;
        $type = (string) $request->query->get('type', '');
        $debut = $this->dateDepuisRequete($request->query->get('debut'));
        $fin = $this->dateDepuisRequete($request->query->get('fin'));

        if ($debut && $fin && $fin < $debut) {
            $this->addFlash('warning', 'La date de fin est antérieure à la date de début : les dates ont été inversées.');
            [$debut, $fin] = [$fin, $debut];
        }

        return $this->render('mouvement/historique.html.twig', [
            'pagination' => Pagination::paginer($mouvements->filtrerQB($produit, $type ?: null, $debut, $fin, $utilisateur), $this->entierPositif($request->query->get('page')), 20),
            'produits' => $produits->findBy([], ['nom' => 'ASC']),
            'utilisateurs' => $utilisateurs->findActifsParRoles(['administrateur', 'gestionnaire']),
            'filtres' => [
                'produit' => $produit?->getId(),
                'utilisateur' => $utilisateur?->getId(),
                'type' => $type,
                'debut' => $debut?->format('Y-m-d'),
                'fin' => $fin?->format('Y-m-d'),
            ],
        ]);
    }

    private function traiterMouvement(Request $request, ProduitRepository $produits, string $type): Response
    {
        $donnees = new MouvementStockDto();
        if ($type === Mouvement::TYPE_ENTREE) {
            $donnees->motif = 'Réception fournisseur';
        }
        // Pré-sélection depuis la fiche produit ou la page des alertes.
        if ($request->isMethod('GET') && $request->query->get('produit')) {
            $donnees->produit = $produits->findOneBy(['id' => $this->entierPositif($request->query->get('produit'), 0), 'actif' => true]);
            if ($type === Mouvement::TYPE_ENTREE) {
                $donnees->fournisseur = $donnees->produit?->getFournisseur();
            }
        }

        $form = $this->createForm(MouvementStockType::class, $donnees, ['type' => $type]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $mouvement = $type === Mouvement::TYPE_ENTREE
                    ? $this->stock->enregistrerEntree($donnees->produit, $donnees->quantite, $this->getUtilisateur(), $donnees->fournisseur, $donnees->date, $donnees->motif, $donnees->commentaire)
                    : $this->stock->enregistrerSortie($donnees->produit, $donnees->quantite, $this->getUtilisateur(), $donnees->motif, $donnees->date, $donnees->commentaire);

                $this->addFlash('success', sprintf(
                    '%s enregistrée : %d unité(s) de « %s ». Stock : %d → %d.',
                    $mouvement->getTypeLibelle(),
                    $mouvement->getQuantite(),
                    $mouvement->getProduit()->getNom(),
                    $mouvement->getStockAvant(),
                    $mouvement->getStockApres(),
                ));
                if ($mouvement->getProduit()->isEnAlerte()) {
                    $this->addFlash('warning', sprintf('Attention : « %s » est en stock faible (%d ≤ seuil %d).', $mouvement->getProduit()->getNom(), $mouvement->getProduit()->getQuantite(), $mouvement->getProduit()->getSeuilAlerte()));
                }

                return $this->redirectToRoute($type === Mouvement::TYPE_ENTREE ? 'app_mouvement_entree' : 'app_mouvement_sortie');
            } catch (OperationRefuseeException $e) {
                $this->addFlash('danger', $e->getMessage());

                return $this->render('mouvement/formulaire.html.twig', ['form' => $form, 'type' => $type], new Response(status: 422));
            }
        }

        return $this->render('mouvement/formulaire.html.twig', ['form' => $form, 'type' => $type]);
    }
}

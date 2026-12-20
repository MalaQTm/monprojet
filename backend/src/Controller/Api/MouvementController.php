<?php

namespace App\Controller\Api;

use App\Dto\MouvementStockDto;
use App\Entity\Mouvement;
use App\Form\MouvementStockType;
use App\Pagination\Pagination;
use App\Repository\MouvementRepository;
use App\Repository\ProduitRepository;
use App\Repository\UtilisateurRepository;
use App\Service\StockService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Entrées (4.5), sorties (4.6) et historique (4.8) des mouvements de stock.
 * Les règles RG05 à RG12 sont appliquées par StockService (transaction + verrou).
 */
#[Route('/api/mouvements')]
#[IsGranted('ROLE_GESTIONNAIRE')]
class MouvementController extends AbstractApiController
{
    public function __construct(private readonly StockService $stock)
    {
    }

    #[Route('', name: 'api_mouvement_liste', methods: ['GET'])]
    public function historique(Request $request, MouvementRepository $mouvements, ProduitRepository $produits, UtilisateurRepository $utilisateurs): JsonResponse
    {
        $q = $request->query;
        $produit = $q->get('produit') ? $produits->find($this->entierPositif($q->get('produit'), 0)) : null;
        $utilisateur = $q->get('utilisateur') ? $utilisateurs->find($this->entierPositif($q->get('utilisateur'), 0)) : null;
        $type = in_array($q->get('type'), [Mouvement::TYPE_ENTREE, Mouvement::TYPE_SORTIE], true) ? (string) $q->get('type') : null;
        $debut = $this->dateDepuisRequete($q->get('debut'));
        $fin = $this->dateDepuisRequete($q->get('fin'));
        $inverse = false;
        if ($debut && $fin && $fin < $debut) {
            [$debut, $fin] = [$fin, $debut];
            $inverse = true;
        }

        $pagination = Pagination::paginer(
            $mouvements->filtrerQB($produit, $type, $debut, $fin, $utilisateur),
            $this->entierPositif($q->get('page')),
            20,
        );

        return $this->json($this->normaliseur()->pagination($pagination, $this->normaliseur()->mouvement(...)) + [
            'avertissement' => $inverse ? 'La date de fin était antérieure à la date de début : les dates ont été inversées.' : null,
        ]);
    }

    #[Route('/entree', name: 'api_mouvement_entree', methods: ['POST'])]
    public function entree(Request $request): JsonResponse
    {
        return $this->enregistrer($request, Mouvement::TYPE_ENTREE);
    }

    #[Route('/sortie', name: 'api_mouvement_sortie', methods: ['POST'])]
    public function sortie(Request $request): JsonResponse
    {
        return $this->enregistrer($request, Mouvement::TYPE_SORTIE);
    }

    private function enregistrer(Request $request, string $type): JsonResponse
    {
        $donnees = new MouvementStockDto();
        $formulaire = $this->soumettre(MouvementStockType::class, $donnees, $this->donnees($request), ['type' => $type]);
        if (!$formulaire->isValid()) {
            return $this->erreursFormulaire($formulaire);
        }

        // OperationRefuseeException (stock insuffisant, produit désactivé…) → 422 via ApiSubscriber.
        $mouvement = $type === Mouvement::TYPE_ENTREE
            ? $this->stock->enregistrerEntree($donnees->produit, $donnees->quantite, $this->getUtilisateur(), $donnees->fournisseur, $donnees->date, $donnees->motif, $donnees->commentaire)
            : $this->stock->enregistrerSortie($donnees->produit, $donnees->quantite, $this->getUtilisateur(), $donnees->motif, $donnees->date, $donnees->commentaire);

        $produit = $mouvement->getProduit();

        return $this->succes(sprintf(
            '%s enregistrée : %d unité(s) de « %s ». Stock : %d → %d.',
            $mouvement->getTypeLibelle(),
            $mouvement->getQuantite(),
            $produit->getNom(),
            $mouvement->getStockAvant(),
            $mouvement->getStockApres(),
        ), [
            'mouvement' => $this->normaliseur()->mouvement($mouvement),
            'produit' => $this->normaliseur()->produit($produit),
            'avertissement' => $produit->isEnAlerte()
                ? sprintf('Attention : « %s » est en stock faible (%d ≤ seuil %d).', $produit->getNom(), $produit->getQuantite(), $produit->getSeuilAlerte())
                : null,
        ], Response::HTTP_CREATED);
    }
}

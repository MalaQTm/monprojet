<?php

namespace App\Controller\Api;

use App\Entity\Produit;
use App\Form\ProduitType;
use App\Pagination\Pagination;
use App\Repository\CategorieRepository;
use App\Repository\LigneCommandeRepository;
use App\Repository\MouvementRepository;
use App\Repository\ProduitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Gestion des produits — CRUD (4.2), recherche, filtres et tri.
 */
#[Route('/api/produits')]
#[IsGranted('ROLE_GESTIONNAIRE')]
class ProduitController extends AbstractApiController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'api_produit_liste', methods: ['GET'])]
    public function liste(Request $request, ProduitRepository $produits, CategorieRepository $categories): JsonResponse
    {
        $q = $request->query;
        $recherche = $this->texte($q->get('q'), 100);
        $categorie = $q->get('categorie') ? $categories->find($this->entierPositif($q->get('categorie'), 0)) : null;
        $etat = (string) $q->get('etat', 'actif');
        $tri = (string) $q->get('tri', 'nom');
        $ordre = strtoupper((string) $q->get('ordre', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        $pagination = Pagination::paginer(
            $produits->rechercherQB($recherche, $categorie, $etat, $tri, $ordre),
            $this->entierPositif($q->get('page')),
            12,
        );

        return $this->json($this->normaliseur()->pagination($pagination, $this->normaliseur()->produit(...)));
    }

    #[Route('', name: 'api_produit_creer', methods: ['POST'])]
    public function creer(Request $request): JsonResponse
    {
        $produit = new Produit();
        $formulaire = $this->soumettre(ProduitType::class, $produit, $this->donnees($request), ['creation' => true]);
        if (!$formulaire->isValid()) {
            return $this->erreursFormulaire($formulaire);
        }
        $this->em->persist($produit);
        $this->em->flush();

        return $this->succes(sprintf('Le produit « %s » a été ajouté avec succès.', $produit->getNom()), [
            'produit' => $this->normaliseur()->produit($produit),
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_produit_afficher', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function afficher(Produit $produit, MouvementRepository $mouvements): JsonResponse
    {
        return $this->json([
            'produit' => $this->normaliseur()->produit($produit),
            'mouvements' => array_map($this->normaliseur()->mouvement(...), $mouvements->filtrerQB($produit)->setMaxResults(10)->getQuery()->getResult()),
            'nbMouvements' => $mouvements->countPourProduit($produit),
        ]);
    }

    /** La quantité n'est pas modifiable ici : uniquement par une entrée ou une sortie de stock. */
    #[Route('/{id}', name: 'api_produit_modifier', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function modifier(Request $request, Produit $produit): JsonResponse
    {
        $formulaire = $this->soumettre(ProduitType::class, $produit, $this->donnees($request), ['creation' => false]);
        if (!$formulaire->isValid()) {
            $this->em->refresh($produit);

            return $this->erreursFormulaire($formulaire);
        }
        $this->em->flush();

        return $this->succes(sprintf('Le produit « %s » a été modifié.', $produit->getNom()), [
            'produit' => $this->normaliseur()->produit($produit),
        ]);
    }

    /** RG13 : un produit lié à un mouvement (ou à une commande) n'est pas supprimé physiquement mais désactivé. */
    #[Route('/{id}', name: 'api_produit_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimer(Produit $produit, MouvementRepository $mouvements, LigneCommandeRepository $lignes): JsonResponse
    {
        if ($mouvements->countPourProduit($produit) > 0 || $lignes->countPourProduit($produit) > 0) {
            $produit->setActif(false);
            $this->em->flush();

            return $this->succes(
                sprintf('Le produit « %s » est lié à l\'historique des mouvements ou des commandes : il a été désactivé au lieu d\'être supprimé.', $produit->getNom()),
                ['resultat' => 'desactive', 'produit' => $this->normaliseur()->produit($produit)],
            );
        }

        $nom = $produit->getNom();
        $this->em->remove($produit);
        $this->em->flush();

        return $this->succes(sprintf('Le produit « %s » a été supprimé définitivement.', $nom), ['resultat' => 'supprime']);
    }

    #[Route('/{id}/statut', name: 'api_produit_statut', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function basculerStatut(Produit $produit): JsonResponse
    {
        $produit->setActif(!$produit->isActif());
        $this->em->flush();

        return $this->succes(
            sprintf('Le produit « %s » a été %s.', $produit->getNom(), $produit->isActif() ? 'réactivé' : 'désactivé'),
            ['produit' => $this->normaliseur()->produit($produit)],
        );
    }
}

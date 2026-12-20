<?php

namespace App\Controller\Api;

use App\Entity\Categorie;
use App\Form\CategorieType;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Gestion des catégories — CRUD (4.3).
 */
#[Route('/api/categories')]
#[IsGranted('ROLE_GESTIONNAIRE')]
class CategorieController extends AbstractApiController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'api_categorie_liste', methods: ['GET'])]
    public function liste(Request $request, CategorieRepository $categories): JsonResponse
    {
        $lignes = $categories->findAvecStatistiques($this->texte($request->query->get('q'), 100));

        return $this->json([
            'elements' => array_map(
                fn (array $l) => $this->normaliseur()->categorie($l['categorie'], $l['nbProduits'], $l['quantiteTotale']),
                $lignes,
            ),
        ]);
    }

    #[Route('', name: 'api_categorie_creer', methods: ['POST'])]
    public function creer(Request $request): JsonResponse
    {
        $categorie = new Categorie();
        $formulaire = $this->soumettre(CategorieType::class, $categorie, $this->donnees($request));
        if (!$formulaire->isValid()) {
            return $this->erreursFormulaire($formulaire);
        }
        $this->em->persist($categorie);
        $this->em->flush();

        return $this->succes(sprintf('La catégorie « %s » a été créée.', $categorie->getNom()), [
            'categorie' => $this->normaliseur()->categorie($categorie),
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_categorie_afficher', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function afficher(Categorie $categorie, CategorieRepository $categories): JsonResponse
    {
        return $this->json(['categorie' => $this->normaliseur()->categorie($categorie, $categories->countProduits($categorie))]);
    }

    #[Route('/{id}', name: 'api_categorie_modifier', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function modifier(Request $request, Categorie $categorie): JsonResponse
    {
        $formulaire = $this->soumettre(CategorieType::class, $categorie, $this->donnees($request));
        if (!$formulaire->isValid()) {
            $this->em->refresh($categorie);

            return $this->erreursFormulaire($formulaire);
        }
        $this->em->flush();

        return $this->succes(sprintf('La catégorie « %s » a été modifiée.', $categorie->getNom()), [
            'categorie' => $this->normaliseur()->categorie($categorie),
        ]);
    }

    /** RG14 : une catégorie associée à des produits ne peut pas être supprimée. */
    #[Route('/{id}', name: 'api_categorie_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimer(Categorie $categorie, CategorieRepository $categories): JsonResponse
    {
        $nbProduits = $categories->countProduits($categorie);
        if ($nbProduits > 0) {
            return $this->refus(sprintf(
                'Suppression refusée : la catégorie « %s » contient %d produit(s). Réaffectez-les d\'abord à une autre catégorie.',
                $categorie->getNom(),
                $nbProduits,
            ), Response::HTTP_CONFLICT);
        }

        $nom = $categorie->getNom();
        $this->em->remove($categorie);
        $this->em->flush();

        return $this->succes(sprintf('La catégorie « %s » a été supprimée.', $nom));
    }
}

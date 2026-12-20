<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Form\CategorieType;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Gestion des catégories — CRUD (4.3).
 */
#[Route('/categories')]
#[IsGranted('ROLE_GESTIONNAIRE')]
class CategorieController extends AbstractAppController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'app_categorie_index', methods: ['GET'])]
    public function index(Request $request, CategorieRepository $categories): Response
    {
        $recherche = trim((string) $request->query->get('q', ''));

        return $this->render('categorie/index.html.twig', [
            'lignes' => $categories->findAvecStatistiques($recherche ?: null),
            'recherche' => $recherche,
        ]);
    }

    #[Route('/nouvelle', name: 'app_categorie_new', methods: ['GET', 'POST'])]
    public function nouvelle(Request $request): Response
    {
        $categorie = new Categorie();
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($categorie);
            $this->em->flush();
            $this->addFlash('success', sprintf('La catégorie « %s » a été créée.', $categorie->getNom()));

            return $this->redirectToRoute('app_categorie_index');
        }

        return $this->render('categorie/formulaire.html.twig', ['form' => $form, 'categorie' => $categorie],
            new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/{id}/modifier', name: 'app_categorie_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function modifier(Request $request, Categorie $categorie): Response
    {
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', sprintf('La catégorie « %s » a été modifiée.', $categorie->getNom()));

            return $this->redirectToRoute('app_categorie_index');
        }

        return $this->render('categorie/formulaire.html.twig', ['form' => $form, 'categorie' => $categorie],
            new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    /** RG14 : une catégorie associée à des produits ne peut pas être supprimée. */
    #[Route('/{id}/supprimer', name: 'app_categorie_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimer(Request $request, Categorie $categorie, CategorieRepository $categories): Response
    {
        $this->verifierCsrf($request, 'supprimer-categorie-'.$categorie->getId());

        $nbProduits = $categories->countProduits($categorie);
        if ($nbProduits > 0) {
            $this->addFlash('danger', sprintf('Suppression refusée : la catégorie « %s » contient %d produit(s). Réaffectez-les d\'abord à une autre catégorie.', $categorie->getNom(), $nbProduits));

            return $this->redirectToRoute('app_categorie_index');
        }

        $nom = $categorie->getNom();
        $this->em->remove($categorie);
        $this->em->flush();
        $this->addFlash('success', sprintf('La catégorie « %s » a été supprimée.', $nom));

        return $this->redirectToRoute('app_categorie_index');
    }
}

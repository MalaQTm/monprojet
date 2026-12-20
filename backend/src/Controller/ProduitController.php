<?php

namespace App\Controller;

use App\Entity\Produit;
use App\Form\ProduitType;
use App\Pagination\Pagination;
use App\Repository\CategorieRepository;
use App\Repository\LigneCommandeRepository;
use App\Repository\MouvementRepository;
use App\Repository\ProduitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Gestion des produits — CRUD (4.2), recherche et filtre par catégorie.
 */
#[Route('/produits')]
#[IsGranted('ROLE_GESTIONNAIRE')]
class ProduitController extends AbstractAppController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'app_produit_index', methods: ['GET'])]
    public function index(Request $request, ProduitRepository $produits, CategorieRepository $categories): Response
    {
        $recherche = trim((string) $request->query->get('q', ''));
        $categorie = $request->query->get('categorie') ? $categories->find($this->entierPositif($request->query->get('categorie'), 0)) : null;
        $etat = (string) $request->query->get('etat', 'actif');
        $tri = (string) $request->query->get('tri', 'nom');
        $ordre = (string) $request->query->get('ordre', 'ASC');

        $pagination = Pagination::paginer(
            $produits->rechercherQB($recherche ?: null, $categorie, $etat, $tri, $ordre),
            $this->entierPositif($request->query->get('page')),
            12,
        );

        return $this->render('produit/index.html.twig', [
            'pagination' => $pagination,
            'categories' => $categories->findBy([], ['nom' => 'ASC']),
            'filtres' => ['q' => $recherche, 'categorie' => $categorie?->getId(), 'etat' => $etat, 'tri' => $tri, 'ordre' => strtoupper($ordre)],
        ]);
    }

    #[Route('/nouveau', name: 'app_produit_new', methods: ['GET', 'POST'])]
    public function nouveau(Request $request): Response
    {
        $produit = new Produit();
        $form = $this->createForm(ProduitType::class, $produit, ['creation' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($produit);
            $this->em->flush();
            $this->addFlash('success', sprintf('Le produit « %s » a été ajouté avec succès.', $produit->getNom()));

            return $this->redirectToRoute('app_produit_show', ['id' => $produit->getId()]);
        }

        return $this->render('produit/formulaire.html.twig', ['form' => $form, 'produit' => $produit, 'creation' => true],
            new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/{id}', name: 'app_produit_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function afficher(Produit $produit, MouvementRepository $mouvements): Response
    {
        return $this->render('produit/afficher.html.twig', [
            'produit' => $produit,
            'mouvements' => $mouvements->filtrerQB($produit)->setMaxResults(10)->getQuery()->getResult(),
            'nb_mouvements' => $mouvements->countPourProduit($produit),
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_produit_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function modifier(Request $request, Produit $produit): Response
    {
        $form = $this->createForm(ProduitType::class, $produit, ['creation' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', sprintf('Le produit « %s » a été modifié.', $produit->getNom()));

            return $this->redirectToRoute('app_produit_show', ['id' => $produit->getId()]);
        }

        return $this->render('produit/formulaire.html.twig', ['form' => $form, 'produit' => $produit, 'creation' => false],
            new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    /**
     * RG13 : un produit lié à un mouvement (ou à une commande) n'est pas supprimé physiquement mais désactivé.
     */
    #[Route('/{id}/supprimer', name: 'app_produit_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimer(Request $request, Produit $produit, MouvementRepository $mouvements, LigneCommandeRepository $lignes): Response
    {
        $this->verifierCsrf($request, 'supprimer-produit-'.$produit->getId());

        if ($mouvements->countPourProduit($produit) > 0 || $lignes->countPourProduit($produit) > 0) {
            $produit->setActif(false);
            $this->em->flush();
            $this->addFlash('warning', sprintf('Le produit « %s » est lié à l\'historique des mouvements ou des commandes : il a été désactivé au lieu d\'être supprimé.', $produit->getNom()));

            return $this->redirectToRoute('app_produit_show', ['id' => $produit->getId()]);
        }

        $nom = $produit->getNom();
        $this->em->remove($produit);
        $this->em->flush();
        $this->addFlash('success', sprintf('Le produit « %s » a été supprimé définitivement.', $nom));

        return $this->redirectToRoute('app_produit_index');
    }

    #[Route('/{id}/statut', name: 'app_produit_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function basculerStatut(Request $request, Produit $produit): Response
    {
        $this->verifierCsrf($request, 'statut-produit-'.$produit->getId());
        $produit->setActif(!$produit->isActif());
        $this->em->flush();
        $this->addFlash('success', sprintf('Le produit « %s » a été %s.', $produit->getNom(), $produit->isActif() ? 'réactivé' : 'désactivé'));

        return $this->redirectToRoute('app_produit_show', ['id' => $produit->getId()]);
    }
}

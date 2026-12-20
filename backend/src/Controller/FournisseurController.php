<?php

namespace App\Controller;

use App\Entity\Fournisseur;
use App\Form\FournisseurType;
use App\Pagination\Pagination;
use App\Repository\FournisseurRepository;
use App\Repository\PaiementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Gestion des fournisseurs — CRUD (4.4).
 */
#[Route('/fournisseurs')]
#[IsGranted('ROLE_GESTIONNAIRE')]
class FournisseurController extends AbstractAppController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'app_fournisseur_index', methods: ['GET'])]
    public function index(Request $request, FournisseurRepository $fournisseurs): Response
    {
        $recherche = trim((string) $request->query->get('q', ''));
        $statut = (string) $request->query->get('statut', 'actif');

        return $this->render('fournisseur/index.html.twig', [
            'pagination' => Pagination::paginer($fournisseurs->rechercherQB($recherche ?: null, $statut), $this->entierPositif($request->query->get('page')), 12),
            'filtres' => ['q' => $recherche, 'statut' => $statut],
        ]);
    }

    #[Route('/nouveau', name: 'app_fournisseur_new', methods: ['GET', 'POST'])]
    public function nouveau(Request $request): Response
    {
        $fournisseur = new Fournisseur();
        $form = $this->createForm(FournisseurType::class, $fournisseur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($fournisseur);
            $this->em->flush();
            $this->addFlash('success', sprintf('Le fournisseur « %s » a été ajouté.', $fournisseur->getNomEntreprise()));

            return $this->redirectToRoute('app_fournisseur_show', ['id' => $fournisseur->getId()]);
        }

        return $this->render('fournisseur/formulaire.html.twig', ['form' => $form, 'fournisseur' => $fournisseur],
            new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/{id}', name: 'app_fournisseur_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function afficher(Fournisseur $fournisseur, PaiementRepository $paiements): Response
    {
        return $this->render('fournisseur/afficher.html.twig', [
            'fournisseur' => $fournisseur,
            'total_paye' => $paiements->totalPour($fournisseur),
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_fournisseur_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function modifier(Request $request, Fournisseur $fournisseur): Response
    {
        $form = $this->createForm(FournisseurType::class, $fournisseur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', 'Les coordonnées du fournisseur ont été mises à jour.');

            return $this->redirectToRoute('app_fournisseur_show', ['id' => $fournisseur->getId()]);
        }

        return $this->render('fournisseur/formulaire.html.twig', ['form' => $form, 'fournisseur' => $fournisseur],
            new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    /** Un fournisseur utilisé dans une opération est désactivé pour préserver l'historique. */
    #[Route('/{id}/supprimer', name: 'app_fournisseur_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimer(Request $request, Fournisseur $fournisseur, FournisseurRepository $fournisseurs): Response
    {
        $this->verifierCsrf($request, 'supprimer-fournisseur-'.$fournisseur->getId());

        if ($fournisseurs->estUtilise($fournisseur)) {
            $fournisseur->setActif(false);
            $this->em->flush();
            $this->addFlash('warning', sprintf('« %s » est lié à des produits, mouvements ou commandes : il a été désactivé afin de préserver l\'historique.', $fournisseur->getNomEntreprise()));

            return $this->redirectToRoute('app_fournisseur_show', ['id' => $fournisseur->getId()]);
        }

        $nom = $fournisseur->getNomEntreprise();
        $this->em->remove($fournisseur);
        $this->em->flush();
        $this->addFlash('success', sprintf('Le fournisseur « %s » a été supprimé.', $nom));

        return $this->redirectToRoute('app_fournisseur_index');
    }

    #[Route('/{id}/statut', name: 'app_fournisseur_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function basculerStatut(Request $request, Fournisseur $fournisseur): Response
    {
        $this->verifierCsrf($request, 'statut-fournisseur-'.$fournisseur->getId());
        $fournisseur->setActif(!$fournisseur->isActif());
        $this->em->flush();
        $this->addFlash('success', sprintf('Le fournisseur « %s » a été %s.', $fournisseur->getNomEntreprise(), $fournisseur->isActif() ? 'réactivé' : 'désactivé'));

        return $this->redirectToRoute('app_fournisseur_show', ['id' => $fournisseur->getId()]);
    }
}

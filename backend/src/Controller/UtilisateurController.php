<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\UtilisateurType;
use App\Pagination\Pagination;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Gestion des comptes utilisateurs — réservée à l'administrateur (section 3 et 10.1.3).
 */
#[Route('/utilisateurs')]
#[IsGranted('ROLE_ADMIN')]
class UtilisateurController extends AbstractAppController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly UtilisateurRepository $utilisateurs,
    ) {
    }

    #[Route('', name: 'app_utilisateur_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $recherche = trim((string) $request->query->get('q', ''));
        $role = (string) $request->query->get('role', '');
        $statut = (string) $request->query->get('statut', '');

        return $this->render('utilisateur/index.html.twig', [
            'pagination' => Pagination::paginer($this->utilisateurs->rechercherQB($recherche ?: null, $role ?: null, $statut ?: null), $this->entierPositif($request->query->get('page')), 15),
            'filtres' => ['q' => $recherche, 'role' => $role, 'statut' => $statut],
            'roles' => Utilisateur::ROLES,
        ]);
    }

    #[Route('/nouveau', name: 'app_utilisateur_new', methods: ['GET', 'POST'])]
    public function nouveau(Request $request): Response
    {
        $utilisateur = new Utilisateur();
        $form = $this->createForm(UtilisateurType::class, $utilisateur, ['creation' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->appliquerMotDePasse($form, $utilisateur);
            $this->normaliserFournisseur($utilisateur);
            $this->em->persist($utilisateur);
            $this->em->flush();
            $this->addFlash('success', sprintf('Le compte de %s (%s) a été créé.', $utilisateur->getNom(), $utilisateur->getRoleLibelle()));

            return $this->redirectToRoute('app_utilisateur_index');
        }

        return $this->render('utilisateur/formulaire.html.twig', ['form' => $form, 'utilisateur' => $utilisateur, 'creation' => true],
            new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/{id}/modifier', name: 'app_utilisateur_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function modifier(Request $request, Utilisateur $utilisateur): Response
    {
        $roleInitial = $utilisateur->getRole();
        $actifInitial = $utilisateur->isActif();
        $form = $this->createForm(UtilisateurType::class, $utilisateur, ['creation' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $estSoiMeme = $utilisateur->getId() === $this->getUtilisateur()->getId();
            if ($estSoiMeme && (!$utilisateur->isActif() || $utilisateur->getRole() !== Utilisateur::ROLE_ADMINISTRATEUR)) {
                $this->addFlash('danger', 'Vous ne pouvez pas désactiver votre propre compte ni retirer votre rôle d\'administrateur.');
                $this->em->refresh($utilisateur);

                return $this->redirectToRoute('app_utilisateur_edit', ['id' => $utilisateur->getId()]);
            }
            if ($roleInitial === Utilisateur::ROLE_ADMINISTRATEUR && $actifInitial
                && (!$utilisateur->isActif() || $utilisateur->getRole() !== Utilisateur::ROLE_ADMINISTRATEUR)
                && $this->utilisateurs->countAdministrateursActifs() <= 1) {
                $this->addFlash('danger', 'Il doit toujours rester au moins un administrateur actif.');
                $this->em->refresh($utilisateur);

                return $this->redirectToRoute('app_utilisateur_index');
            }

            $this->appliquerMotDePasse($form, $utilisateur);
            $this->normaliserFournisseur($utilisateur);
            $this->em->flush();
            $this->addFlash('success', sprintf('Le compte de %s a été mis à jour.', $utilisateur->getNom()));

            return $this->redirectToRoute('app_utilisateur_index');
        }

        return $this->render('utilisateur/formulaire.html.twig', ['form' => $form, 'utilisateur' => $utilisateur, 'creation' => false],
            new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/{id}/statut', name: 'app_utilisateur_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function basculerStatut(Request $request, Utilisateur $utilisateur): Response
    {
        $this->verifierCsrf($request, 'statut-utilisateur-'.$utilisateur->getId());

        if ($utilisateur->getId() === $this->getUtilisateur()->getId()) {
            $this->addFlash('danger', 'Vous ne pouvez pas désactiver votre propre compte.');
        } elseif ($utilisateur->isAdministrateur() && $utilisateur->isActif() && $this->utilisateurs->countAdministrateursActifs() <= 1) {
            $this->addFlash('danger', 'Il doit toujours rester au moins un administrateur actif.');
        } else {
            $utilisateur->setActif(!$utilisateur->isActif());
            $this->em->flush();
            $this->addFlash('success', sprintf('Le compte de %s a été %s.', $utilisateur->getNom(), $utilisateur->isActif() ? 'activé' : 'désactivé'));
        }

        return $this->redirectToRoute('app_utilisateur_index');
    }

    /** Suppression possible seulement si le compte n'a aucune activité ; sinon il faut le désactiver. */
    #[Route('/{id}/supprimer', name: 'app_utilisateur_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimer(Request $request, Utilisateur $utilisateur): Response
    {
        $this->verifierCsrf($request, 'supprimer-utilisateur-'.$utilisateur->getId());

        if ($utilisateur->getId() === $this->getUtilisateur()->getId()) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');

            return $this->redirectToRoute('app_utilisateur_index');
        }
        if ($utilisateur->isAdministrateur() && $utilisateur->isActif() && $this->utilisateurs->countAdministrateursActifs() <= 1) {
            $this->addFlash('danger', 'Il doit toujours rester au moins un administrateur actif.');

            return $this->redirectToRoute('app_utilisateur_index');
        }

        $nom = $utilisateur->getNom();
        if ($this->utilisateurs->aDeLActivite($utilisateur)) {
            $this->addFlash('warning', sprintf('Le compte de %s est lié à des mouvements ou des commandes : désactivez-le plutôt que de le supprimer.', $nom));

            return $this->redirectToRoute('app_utilisateur_index');
        }

        $this->em->remove($utilisateur);
        $this->em->flush();
        $this->addFlash('success', sprintf('Le compte de %s a été supprimé.', $nom));

        return $this->redirectToRoute('app_utilisateur_index');
    }

    private function appliquerMotDePasse(FormInterface $form, Utilisateur $utilisateur): void
    {
        $motDePasse = $form->get('motDePasseClair')->getData();
        if ($motDePasse) {
            $utilisateur->setMotDePasse($this->hasher->hashPassword($utilisateur, $motDePasse));
        }
    }

    private function normaliserFournisseur(Utilisateur $utilisateur): void
    {
        if (!$utilisateur->isFournisseur()) {
            $utilisateur->setFournisseur(null);
        }
    }
}

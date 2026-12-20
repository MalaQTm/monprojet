<?php

namespace App\Controller\Api;

use App\Entity\Utilisateur;
use App\Form\UtilisateurType;
use App\Pagination\Pagination;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Gestion des comptes utilisateurs — réservée à l'administrateur (section 3 et 10.1.3).
 */
#[Route('/api/utilisateurs')]
#[IsGranted('ROLE_ADMIN')]
class UtilisateurController extends AbstractApiController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly UtilisateurRepository $utilisateurs,
    ) {
    }

    #[Route('', name: 'api_utilisateur_liste', methods: ['GET'])]
    public function liste(Request $request): JsonResponse
    {
        $q = $request->query;
        $role = array_key_exists((string) $q->get('role'), Utilisateur::ROLES) ? (string) $q->get('role') : null;
        $statut = in_array($q->get('statut'), ['actif', 'inactif'], true) ? (string) $q->get('statut') : null;

        $pagination = Pagination::paginer(
            $this->utilisateurs->rechercherQB($this->texte($q->get('q'), 100), $role, $statut),
            $this->entierPositif($q->get('page')),
            15,
        );

        return $this->json($this->normaliseur()->pagination($pagination, $this->normaliseur()->utilisateur(...)));
    }

    /**
     * Corps attendu : {"nom", "email", "role", "fournisseur", "actif", "motDePasseClair": {"first", "second"}}.
     */
    #[Route('', name: 'api_utilisateur_creer', methods: ['POST'])]
    public function creer(Request $request): JsonResponse
    {
        $utilisateur = new Utilisateur();
        $formulaire = $this->soumettre(UtilisateurType::class, $utilisateur, $this->donnees($request), ['creation' => true]);
        if (!$formulaire->isValid()) {
            return $this->erreursFormulaire($formulaire);
        }
        $this->appliquerMotDePasse($formulaire, $utilisateur);
        $this->normaliserFournisseur($utilisateur);
        $this->em->persist($utilisateur);
        $this->em->flush();

        return $this->succes(sprintf('Le compte de %s (%s) a été créé.', $utilisateur->getNom(), $utilisateur->getRoleLibelle()), [
            'utilisateur' => $this->normaliseur()->utilisateur($utilisateur),
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_utilisateur_afficher', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function afficher(Utilisateur $utilisateur): JsonResponse
    {
        return $this->json(['utilisateur' => $this->normaliseur()->utilisateur($utilisateur)]);
    }

    #[Route('/{id}', name: 'api_utilisateur_modifier', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function modifier(Request $request, Utilisateur $utilisateur): JsonResponse
    {
        $roleInitial = $utilisateur->getRole();
        $actifInitial = $utilisateur->isActif();
        $formulaire = $this->soumettre(UtilisateurType::class, $utilisateur, $this->donnees($request), ['creation' => false]);
        if (!$formulaire->isValid()) {
            $this->em->refresh($utilisateur);

            return $this->erreursFormulaire($formulaire);
        }

        $estSoiMeme = $utilisateur->getId() === $this->getUtilisateur()->getId();
        if ($estSoiMeme && (!$utilisateur->isActif() || $utilisateur->getRole() !== Utilisateur::ROLE_ADMINISTRATEUR)) {
            $this->em->refresh($utilisateur);

            return $this->refus('Vous ne pouvez pas désactiver votre propre compte ni retirer votre rôle d\'administrateur.');
        }
        if ($roleInitial === Utilisateur::ROLE_ADMINISTRATEUR && $actifInitial
            && (!$utilisateur->isActif() || $utilisateur->getRole() !== Utilisateur::ROLE_ADMINISTRATEUR)
            && $this->utilisateurs->countAdministrateursActifs() <= 1) {
            $this->em->refresh($utilisateur);

            return $this->refus('Il doit toujours rester au moins un administrateur actif.');
        }

        $this->appliquerMotDePasse($formulaire, $utilisateur);
        $this->normaliserFournisseur($utilisateur);
        $this->em->flush();

        return $this->succes(sprintf('Le compte de %s a été mis à jour.', $utilisateur->getNom()), [
            'utilisateur' => $this->normaliseur()->utilisateur($utilisateur),
        ]);
    }

    #[Route('/{id}/statut', name: 'api_utilisateur_statut', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function basculerStatut(Utilisateur $utilisateur): JsonResponse
    {
        if ($utilisateur->getId() === $this->getUtilisateur()->getId()) {
            return $this->refus('Vous ne pouvez pas désactiver votre propre compte.');
        }
        if ($utilisateur->isAdministrateur() && $utilisateur->isActif() && $this->utilisateurs->countAdministrateursActifs() <= 1) {
            return $this->refus('Il doit toujours rester au moins un administrateur actif.');
        }

        $utilisateur->setActif(!$utilisateur->isActif());
        $this->em->flush();

        return $this->succes(sprintf('Le compte de %s a été %s.', $utilisateur->getNom(), $utilisateur->isActif() ? 'activé' : 'désactivé'), [
            'utilisateur' => $this->normaliseur()->utilisateur($utilisateur),
        ]);
    }

    /** Suppression possible seulement si le compte n'a aucune activité ; sinon il faut le désactiver. */
    #[Route('/{id}', name: 'api_utilisateur_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimer(Utilisateur $utilisateur): JsonResponse
    {
        if ($utilisateur->getId() === $this->getUtilisateur()->getId()) {
            return $this->refus('Vous ne pouvez pas supprimer votre propre compte.');
        }
        if ($utilisateur->isAdministrateur() && $utilisateur->isActif() && $this->utilisateurs->countAdministrateursActifs() <= 1) {
            return $this->refus('Il doit toujours rester au moins un administrateur actif.');
        }
        if ($this->utilisateurs->aDeLActivite($utilisateur)) {
            return $this->refus(sprintf('Le compte de %s est lié à des mouvements ou des commandes : désactivez-le plutôt que de le supprimer.', $utilisateur->getNom()), Response::HTTP_CONFLICT);
        }

        $nom = $utilisateur->getNom();
        $this->em->remove($utilisateur);
        $this->em->flush();

        return $this->succes(sprintf('Le compte de %s a été supprimé.', $nom));
    }

    private function appliquerMotDePasse(FormInterface $formulaire, Utilisateur $utilisateur): void
    {
        $motDePasse = $formulaire->get('motDePasseClair')->getData();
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

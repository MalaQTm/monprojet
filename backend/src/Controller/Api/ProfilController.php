<?php

namespace App\Controller\Api;

use App\Entity\Notification;
use App\Form\ChangementMotDePasseType;
use App\Pagination\Pagination;
use App\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Profil de l'utilisateur connecté (tous les rôles) : changement de mot de passe et notifications internes.
 */
#[Route('/api')]
class ProfilController extends AbstractApiController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('/profil', name: 'api_profil', methods: ['GET'])]
    public function profil(): JsonResponse
    {
        return $this->json(['utilisateur' => $this->normaliseur()->utilisateur($this->getUtilisateur())]);
    }

    /**
     * Corps attendu : {"motDePasseActuel": "…", "nouveauMotDePasse": {"first": "…", "second": "…"}}.
     */
    #[Route('/profil/mot-de-passe', name: 'api_profil_mot_de_passe', methods: ['POST'])]
    public function motDePasse(Request $request, UserPasswordHasherInterface $hasher): JsonResponse
    {
        $formulaire = $this->soumettre(ChangementMotDePasseType::class, null, $this->donnees($request));
        if (!$formulaire->isValid()) {
            return $this->erreursFormulaire($formulaire);
        }
        $utilisateur = $this->getUtilisateur();
        $utilisateur->setMotDePasse($hasher->hashPassword($utilisateur, $formulaire->get('nouveauMotDePasse')->getData()));
        $this->em->flush();

        return $this->succes('Votre mot de passe a été modifié.');
    }

    #[Route('/notifications', name: 'api_notifications', methods: ['GET'])]
    public function notifications(Request $request, NotificationRepository $notifications): JsonResponse
    {
        $qb = $notifications->createQueryBuilder('n')
            ->andWhere('n.utilisateur = :u')->setParameter('u', $this->getUtilisateur())
            ->orderBy('n.dateCreation', 'DESC')->addOrderBy('n.id', 'DESC');

        return $this->json($this->normaliseur()->pagination(
            Pagination::paginer($qb, $this->entierPositif($request->query->get('page')), 20),
            $this->normaliseur()->notification(...),
        ));
    }

    /** Marque la notification comme lue ; le frontend suit ensuite son lien interne. */
    #[Route('/notifications/{id}/lue', name: 'api_notification_lue', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function marquerLue(Notification $notification): JsonResponse
    {
        if ($notification->getUtilisateur()->getId() !== $this->getUtilisateur()->getId()) {
            throw $this->createNotFoundException();
        }
        $notification->setLue(true);
        $this->em->flush();

        // Seuls les liens internes (chemins relatifs) sont transmis.
        $lien = $notification->getLien();
        $lienSur = $lien && str_starts_with($lien, '/') && !str_starts_with($lien, '//') ? $lien : null;

        return $this->succes(null, ['lien' => $lienSur]);
    }

    #[Route('/notifications/tout-lire', name: 'api_notifications_tout_lire', methods: ['POST'])]
    public function toutLire(NotificationRepository $notifications): JsonResponse
    {
        $nombre = $notifications->marquerToutesLues($this->getUtilisateur());

        return $this->succes($nombre > 0 ? sprintf('%d notification(s) marquée(s) comme lue(s).', $nombre) : 'Aucune notification non lue.');
    }
}

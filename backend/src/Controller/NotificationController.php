<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Pagination\Pagination;
use App\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Notifications internes de l'utilisateur connecté.
 */
#[Route('/notifications')]
class NotificationController extends AbstractAppController
{
    #[Route('', name: 'app_notifications', methods: ['GET'])]
    public function index(Request $request, NotificationRepository $notifications): Response
    {
        $qb = $notifications->createQueryBuilder('n')
            ->andWhere('n.utilisateur = :u')->setParameter('u', $this->getUtilisateur())
            ->orderBy('n.dateCreation', 'DESC')->addOrderBy('n.id', 'DESC');

        return $this->render('notification/index.html.twig', [
            'pagination' => Pagination::paginer($qb, $this->entierPositif($request->query->get('page')), 20),
        ]);
    }

    #[Route('/{id}/ouvrir', name: 'app_notification_ouvrir', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function ouvrir(Notification $notification, EntityManagerInterface $em): Response
    {
        if ($notification->getUtilisateur()->getId() !== $this->getUtilisateur()->getId()) {
            throw $this->createNotFoundException();
        }
        $notification->setLue(true);
        $em->flush();

        // Seuls les liens internes (chemins relatifs) sont suivis.
        $lien = $notification->getLien();
        if ($lien && str_starts_with($lien, '/') && !str_starts_with($lien, '//')) {
            return $this->redirect($lien);
        }

        return $this->redirectToRoute('app_notifications');
    }

    #[Route('/tout-lire', name: 'app_notifications_tout_lire', methods: ['POST'])]
    public function toutLire(Request $request, NotificationRepository $notifications): Response
    {
        $this->verifierCsrf($request, 'notifications-tout-lire');
        $nombre = $notifications->marquerToutesLues($this->getUtilisateur());
        $this->addFlash('success', $nombre > 0 ? sprintf('%d notification(s) marquée(s) comme lue(s).', $nombre) : 'Aucune notification non lue.');

        return $this->redirect($request->headers->get('referer') && str_contains((string) $request->headers->get('referer'), $request->getHost()) ? $request->headers->get('referer') : $this->generateUrl('app_notifications'));
    }
}

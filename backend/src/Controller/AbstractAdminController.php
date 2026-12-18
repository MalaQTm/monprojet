<?php

namespace App\Controller;

use App\Security\AuthenticatedUser;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

abstract class AbstractAdminController extends AbstractController
{
    public function __construct(protected readonly Connection $connection)
    {
    }

    protected function renderAdmin(string $template, array $data): Response
    {
        $user = $this->getUser();
        $unreadCount = $user instanceof AuthenticatedUser
            ? $this->connection->fetchOne('SELECT COUNT(*) FROM notification WHERE id_utilisateur = ? AND lu = 0', [$user->getId()])
            : 0;
        $alertCount = $this->connection->fetchOne('SELECT COUNT(*) FROM produit WHERE actif = 1 AND stock_actuel <= stock_min');

        return $this->render($template, $data + [
            'unread_notifications' => (int) $unreadCount,
            'alert_count' => (int) $alertCount,
            'user' => $user,
            'notifications' => $user instanceof AuthenticatedUser
                ? $this->connection->fetchAllAssociative(
                    'SELECT type, message, date_creation FROM notification
                     WHERE id_utilisateur = ? ORDER BY date_creation DESC LIMIT 5',
                    [$user->getId()]
                )
                : [],
        ]);
    }

    protected function recordAudit(
        AuthenticatedUser $user,
        string $action,
        string $entity,
        ?int $entityId,
        string $details,
    ): void {
        $this->connection->insert('journal_audit', [
            'id_utilisateur' => $user->getId(),
            'email' => $user->getUserIdentifier(),
            'action' => $action,
            'entite' => $entity,
            'id_entite' => $entityId,
            'details' => $details,
        ]);
    }
}

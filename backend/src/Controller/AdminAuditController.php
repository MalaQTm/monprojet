<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AdminAuditController extends AbstractAdminController
{
    private const PER_PAGE = 50;

    /** Libellés lisibles des actions enregistrées dans journal_audit. */
    public const ACTION_LABELS = [
        'login_success' => ['Connexion réussie', 'is-ok'],
        'login_failure' => ['Échec de connexion', 'is-danger'],
        'password_changed' => ['Mot de passe modifié', 'is-info'],
        'profile_updated' => ['Profil modifié', 'is-info'],
        'product_created' => ['Produit ajouté', 'is-ok'],
        'product_updated' => ['Produit modifié', 'is-info'],
        'product_deactivated' => ['Produit désactivé', 'is-warning'],
        'category_created' => ['Catégorie ajoutée', 'is-ok'],
        'category_updated' => ['Catégorie modifiée', 'is-info'],
        'category_deleted' => ['Catégorie supprimée', 'is-danger'],
        'supplier_created' => ['Fournisseur créé', 'is-ok'],
        'supplier_updated' => ['Fournisseur modifié', 'is-info'],
        'supplier_deactivated' => ['Fournisseur désactivé', 'is-warning'],
        'supplier_activated' => ['Fournisseur réactivé', 'is-ok'],
        'supplier_password_reset' => ['Mot de passe fournisseur réinitialisé', 'is-warning'],
        'stock_entry' => ['Entrée de stock', 'is-ok'],
        'stock_exit' => ['Sortie de stock', 'is-warning'],
        'stock_threshold_updated' => ['Seuil modifié', 'is-info'],
        'order_created' => ['Commande créée', 'is-ok'],
        'order_step' => ['Étape de commande', 'is-info'],
        'order_cancelled' => ['Commande annulée', 'is-danger'],
        'report_exported' => ['Export Excel', 'is-info'],
    ];

    #[Route('/admin/audit', name: 'admin_audit', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim((string) $request->query->get('q', ''));
        $action = (string) $request->query->get('action', '');
        $userId = max(0, (int) $request->query->get('user', 0));
        $start = $this->validDate((string) $request->query->get('start', ''));
        $end = $this->validDate((string) $request->query->get('end', ''));
        $page = max(1, (int) $request->query->get('page', 1));

        $where = ' WHERE 1 = 1';
        $params = [];
        if ($query !== '') {
            $where .= ' AND (a.email LIKE ? OR a.details LIKE ? OR a.adresse_ip LIKE ?)';
            array_push($params, '%'.$query.'%', '%'.$query.'%', '%'.$query.'%');
        }
        if ($action !== '' && preg_match('/^[a-z_]{1,80}$/', $action)) {
            $where .= ' AND a.action = ?';
            $params[] = $action;
        }
        if ($userId > 0) {
            $where .= ' AND a.id_utilisateur = ?';
            $params[] = $userId;
        }
        if ($start !== null) {
            $where .= ' AND a.date_action >= ?';
            $params[] = $start.' 00:00:00';
        }
        if ($end !== null) {
            $where .= ' AND a.date_action <= ?';
            $params[] = $end.' 23:59:59';
        }

        $total = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM journal_audit a'.$where, $params);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);

        $entries = $this->connection->fetchAllAssociative(
            'SELECT a.date_action, a.email, a.action, a.entite, a.id_entite, a.details, a.adresse_ip,
                    u.prenom, u.nom, u.role
             FROM journal_audit a
             LEFT JOIN utilisateur u ON u.id_utilisateur = a.id_utilisateur'
            .$where.' ORDER BY a.date_action DESC, a.id_audit DESC LIMIT '.self::PER_PAGE.' OFFSET '.(($page - 1) * self::PER_PAGE),
            $params
        );

        return $this->renderAdmin('admin/audit.html.twig', [
            'entries' => $entries,
            'labels' => self::ACTION_LABELS,
            'actions' => $this->connection->fetchFirstColumn('SELECT DISTINCT action FROM journal_audit ORDER BY action'),
            'users' => $this->connection->fetchAllAssociative('SELECT id_utilisateur, prenom, nom, role FROM utilisateur ORDER BY nom, prenom'),
            'stats' => $this->connection->fetchAssociative(
                "SELECT
                    SUM(date_action >= CURRENT_DATE) AS today,
                    SUM(action = 'login_success' AND date_action >= CURRENT_DATE - INTERVAL 7 DAY) AS logins,
                    SUM(action = 'login_failure' AND date_action >= CURRENT_DATE - INTERVAL 7 DAY) AS failures,
                    COUNT(*) AS total
                 FROM journal_audit"
            ),
            'filters' => ['q' => $query, 'action' => $action, 'user' => $userId, 'start' => $start ?? '', 'end' => $end ?? ''],
            'pagination' => ['page' => $page, 'pages' => $pages, 'total' => $total],
            'page_title' => 'Audit général',
            'active_section' => 'audit',
        ]);
    }

    private function validDate(string $value): ?string
    {
        $value = trim($value);
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}

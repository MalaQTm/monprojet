<?php

namespace App\Controller;

use App\Security\AuthenticatedUser;
use App\Service\StockAlertService;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin')]
final class AdminController extends AbstractAdminController
{
    #[Route('', name: 'admin_dashboard', methods: ['GET'])]
    public function dashboard(): Response
    {
        $stats = $this->connection->fetchAssociative(
            'SELECT
                (SELECT COUNT(*) FROM produit WHERE actif = 1) AS products,
                (SELECT COUNT(*) FROM categorie) AS categories,
                (SELECT COUNT(*) FROM fournisseur WHERE actif = 1) AS suppliers,
                (SELECT COUNT(*) FROM produit WHERE actif = 1 AND stock_actuel <= stock_min) AS low_stock,
                (SELECT COUNT(*) FROM commande WHERE etape < 5 AND statut <> \'annulee\') AS open_orders,
                (SELECT COALESCE(SUM(stock_actuel * prix_achat), 0) FROM produit WHERE actif = 1) AS stock_value'
        );

        $periodStart = (new \DateTimeImmutable('first day of this month'))->modify('-5 months');
        $monthlyRows = $this->connection->fetchAllAssociative(
            "SELECT DATE_FORMAT(date_mouvement, '%Y-%m') AS period,
                    SUM(CASE WHEN type_mouvement = 'entree' THEN quantite ELSE 0 END) AS entries,
                    SUM(CASE WHEN type_mouvement = 'sortie' THEN quantite ELSE 0 END) AS exits
             FROM mouvement_stock
             WHERE date_mouvement >= ?
             GROUP BY DATE_FORMAT(date_mouvement, '%Y-%m')
             ORDER BY period",
            [$periodStart->format('Y-m-d')]
        );
        $monthly = [];
        foreach ($monthlyRows as $row) {
            $monthly[$row['period']] = $row;
        }

        $monthLabels = [];
        $entryValues = [];
        $exitValues = [];
        for ($offset = 0; $offset < 6; ++$offset) {
            $month = $periodStart->modify(sprintf('+%d months', $offset));
            $key = $month->format('Y-m');
            $monthLabels[] = $month->format('m/Y');
            $entryValues[] = (int) ($monthly[$key]['entries'] ?? 0);
            $exitValues[] = (int) ($monthly[$key]['exits'] ?? 0);
        }

        $categoryRows = $this->connection->fetchAllAssociative(
            'SELECT c.nom, COALESCE(SUM(p.stock_actuel), 0) AS quantity
             FROM categorie c
             LEFT JOIN produit p ON p.id_categorie = c.id_categorie AND p.actif = 1
             GROUP BY c.id_categorie, c.nom
             ORDER BY quantity DESC, c.nom'
        );
        $topOutgoing = $this->connection->fetchAllAssociative(
            "SELECT p.nom, SUM(m.quantite) AS quantity
             FROM mouvement_stock m
             INNER JOIN produit p ON p.id_produit = m.id_produit
             WHERE m.type_mouvement = 'sortie'
             GROUP BY p.id_produit, p.nom
             ORDER BY quantity DESC
             LIMIT 5"
        );
        $recentMovements = $this->connection->fetchAllAssociative(
            'SELECT m.type_mouvement, m.quantite, m.date_mouvement, m.motif,
                    p.nom AS produit, u.prenom, u.nom AS utilisateur_nom
             FROM mouvement_stock m
             INNER JOIN produit p ON p.id_produit = m.id_produit
             INNER JOIN utilisateur u ON u.id_utilisateur = m.id_utilisateur
             ORDER BY m.date_mouvement DESC, m.id_mouvement DESC
             LIMIT 10'
        );
        $criticalAlerts = $this->connection->fetchAllAssociative(
            'SELECT id_produit, nom, stock_actuel, stock_min
             FROM produit
             WHERE actif = 1 AND stock_actuel <= stock_min
             ORDER BY (stock_actuel = 0) DESC, stock_actuel ASC, stock_min DESC
             LIMIT 5'
        );

        return $this->renderAdmin('admin/dashboard.html.twig', [
            'stats' => $stats,
            'chart_data' => [
                'months' => $monthLabels,
                'entries' => $entryValues,
                'exits' => $exitValues,
                'categories' => array_column($categoryRows, 'nom'),
                'category_quantities' => array_map('intval', array_column($categoryRows, 'quantity')),
                'top_products' => array_column($topOutgoing, 'nom'),
                'top_quantities' => array_map('intval', array_column($topOutgoing, 'quantity')),
            ],
            'recent_movements' => $recentMovements,
            'critical_alerts' => $criticalAlerts,
            'page_title' => 'Tableau de bord',
            'active_section' => 'dashboard',
        ]);
    }

    #[Route('/produits', name: 'admin_products', methods: ['GET'])]
    public function products(Request $request): Response
    {
        $query = trim((string) $request->query->get('q', ''));
        $categoryId = (int) $request->query->get('category', 0);
        $supplierId = (int) $request->query->get('supplier', 0);
        $status = (string) $request->query->get('status', '');

        $sql = 'SELECT p.id_produit, p.reference, p.nom, p.description, p.prix_achat, p.prix,
                       p.stock_actuel, p.stock_min, p.actif, p.id_categorie, p.id_fournisseur,
                       c.nom AS categorie, f.raison_sociale AS fournisseur
                FROM produit p
                INNER JOIN categorie c ON c.id_categorie = p.id_categorie
                LEFT JOIN fournisseur f ON f.id_fournisseur = p.id_fournisseur
                WHERE 1 = 1';
        $params = [];

        if ($query !== '') {
            $sql .= ' AND (p.nom LIKE ? OR p.reference LIKE ?)';
            $params[] = '%'.$query.'%';
            $params[] = '%'.$query.'%';
        }
        if ($categoryId > 0) {
            $sql .= ' AND p.id_categorie = ?';
            $params[] = $categoryId;
        }
        if ($supplierId > 0) {
            $sql .= ' AND p.id_fournisseur = ?';
            $params[] = $supplierId;
        }
        if ($status === 'low') {
            $sql .= ' AND p.actif = 1 AND p.stock_actuel <= p.stock_min AND p.stock_actuel > 0';
        } elseif ($status === 'empty') {
            $sql .= ' AND p.actif = 1 AND p.stock_actuel = 0';
        } elseif ($status === 'ok') {
            $sql .= ' AND p.actif = 1 AND p.stock_actuel > p.stock_min';
        } elseif ($status === 'inactive') {
            $sql .= ' AND p.actif = 0';
        } else {
            $sql .= ' AND p.actif = 1';
        }
        $sql .= ' ORDER BY p.nom';

        return $this->renderAdmin('admin/products.html.twig', [
            'products' => $this->connection->fetchAllAssociative($sql, $params),
            'categories' => $this->connection->fetchAllAssociative('SELECT id_categorie, nom FROM categorie ORDER BY nom'),
            'suppliers' => $this->connection->fetchAllAssociative(
                'SELECT id_fournisseur, raison_sociale FROM fournisseur WHERE actif = 1 ORDER BY raison_sociale'
            ),
            'filters' => ['q' => $query, 'category' => $categoryId, 'supplier' => $supplierId, 'status' => $status],
            'page_title' => 'Produits',
            'active_section' => 'produits',
        ]);
    }

    #[Route('/produits/enregistrer', name: 'admin_product_save', methods: ['POST'])]
    public function saveProduct(Request $request, StockAlertService $stockAlerts): Response
    {
        $user = $this->getUser();
        if (!$user instanceof AuthenticatedUser) {
            throw $this->createAccessDeniedException();
        }
        if (!$this->isCsrfTokenValid('product_save', (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $id = max(0, (int) $request->request->get('id_produit', 0));
        $name = trim((string) $request->request->get('nom', ''));
        $reference = strtoupper(trim((string) $request->request->get('reference', '')));
        $description = trim((string) $request->request->get('description', ''));
        $categoryId = (int) $request->request->get('id_categorie', 0);
        $supplierValue = (string) $request->request->get('id_fournisseur', '');
        $supplierId = $supplierValue === '' ? null : (int) $supplierValue;
        $salePrice = $this->parseDecimal($request->request->get('prix'));
        $purchasePrice = $this->parseDecimal($request->request->get('prix_achat'));
        $minimumStock = $this->parseInteger($request->request->get('stock_min'));
        $initialStock = $this->parseInteger($request->request->get('stock_initial'));

        $errors = [];
        if ($name === '' || mb_strlen($name) > 150) {
            $errors[] = 'Le nom du produit est obligatoire (150 caractères maximum).';
        }
        if ($reference === '' || mb_strlen($reference) > 40) {
            $errors[] = 'La référence est obligatoire (40 caractères maximum).';
        }
        if ($salePrice === null || $salePrice < 0 || $purchasePrice === null || $purchasePrice < 0) {
            $errors[] = 'Les prix doivent être numériques et positifs ou égaux à zéro.';
        }
        if ($minimumStock === null || $minimumStock < 0) {
            $errors[] = 'Le seuil doit être un entier positif ou égal à zéro.';
        }
        if ($id === 0 && ($initialStock === null || $initialStock < 0)) {
            $errors[] = 'Le stock initial doit être un entier positif ou égal à zéro.';
        }
        if ($categoryId < 1 || !$this->connection->fetchOne('SELECT 1 FROM categorie WHERE id_categorie = ?', [$categoryId])) {
            $errors[] = 'Sélectionnez une catégorie valide.';
        }
        if ($supplierId !== null && !$this->connection->fetchOne(
            'SELECT 1 FROM fournisseur WHERE id_fournisseur = ? AND actif = 1',
            [$supplierId]
        )) {
            $errors[] = 'Sélectionnez un fournisseur actif.';
        }
        if ($this->connection->fetchOne(
            'SELECT 1 FROM produit WHERE reference = ? AND id_produit <> ?',
            [$reference, $id]
        )) {
            $errors[] = 'Cette référence est déjà utilisée.';
        }
        if ($id > 0 && !$this->connection->fetchOne('SELECT 1 FROM produit WHERE id_produit = ?', [$id])) {
            $errors[] = 'Le produit demandé n’existe plus.';
        }

        if ($errors !== []) {
            foreach ($errors as $error) {
                $this->addFlash('error', $error);
            }

            return $this->redirectToRoute('admin_products');
        }

        $this->connection->transactional(function (Connection $connection) use (
            $id,
            $name,
            $reference,
            $description,
            $categoryId,
            $supplierId,
            $salePrice,
            $purchasePrice,
            $minimumStock,
            $initialStock,
            $user,
            $stockAlerts
        ): void {
            $values = [
                'reference' => $reference,
                'nom' => $name,
                'description' => $description !== '' ? $description : null,
                'prix_achat' => $purchasePrice,
                'prix' => $salePrice,
                'stock_min' => $minimumStock,
                'id_categorie' => $categoryId,
                'id_fournisseur' => $supplierId,
            ];

            if ($id > 0) {
                $connection->update('produit', $values, ['id_produit' => $id]);
                $productId = $id;
                $action = 'product_updated';
                $currentStock = (int) $connection->fetchOne('SELECT stock_actuel FROM produit WHERE id_produit = ?', [$id]);
            } else {
                $values['stock_actuel'] = $initialStock;
                $values['actif'] = 1;
                $connection->insert('produit', $values);
                $productId = (int) $connection->lastInsertId();
                $action = 'product_created';
                $currentStock = $initialStock;

                if ($initialStock > 0) {
                    $connection->insert('mouvement_stock', [
                        'type_mouvement' => 'entree',
                        'quantite' => $initialStock,
                        'motif' => 'Stock initial',
                        'id_produit' => $productId,
                        'id_utilisateur' => $user->getId(),
                        'id_fournisseur' => $supplierId,
                    ]);
                }
            }

            $stockAlerts->synchronize($productId, $currentStock, $minimumStock);
            $connection->insert('journal_audit', [
                'id_utilisateur' => $user->getId(),
                'email' => $user->getUserIdentifier(),
                'action' => $action,
                'entite' => 'produit',
                'id_entite' => $productId,
                'details' => sprintf('Produit %s (%s).', $name, $reference),
            ]);
        });

        $this->addFlash('success', $id > 0 ? 'Le produit a été modifié.' : 'Le produit a été ajouté.');

        return $this->redirectToRoute('admin_products');
    }

    #[Route('/produits/{id}/desactiver', name: 'admin_product_deactivate', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function deactivateProduct(int $id, Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof AuthenticatedUser) {
            throw $this->createAccessDeniedException();
        }
        if (!$this->isCsrfTokenValid('product_deactivate_'.$id, (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $product = $this->connection->fetchAssociative(
            'SELECT nom FROM produit WHERE id_produit = ? AND actif = 1',
            [$id]
        );
        if ($product === false) {
            $this->addFlash('error', 'Ce produit est introuvable ou déjà désactivé.');
            return $this->redirectToRoute('admin_products');
        }

        $this->connection->transactional(function (Connection $connection) use ($id, $product, $user): void {
            $connection->update('produit', ['actif' => 0], ['id_produit' => $id]);
            $connection->insert('journal_audit', [
                'id_utilisateur' => $user->getId(),
                'email' => $user->getUserIdentifier(),
                'action' => 'product_deactivated',
                'entite' => 'produit',
                'id_entite' => $id,
                'details' => sprintf('Produit %s désactivé.', $product['nom']),
            ]);
        });

        $this->addFlash('success', 'Le produit a été désactivé, son historique est conservé.');

        return $this->redirectToRoute('admin_products');
    }

    #[Route('/notifications/read', name: 'admin_notifications_read', methods: ['POST'])]
    public function markNotificationsRead(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof AuthenticatedUser) {
            throw $this->createAccessDeniedException();
        }
        if (!$this->isCsrfTokenValid('notifications_read', (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $this->connection->update('notification', ['lu' => 1], ['id_utilisateur' => $user->getId(), 'lu' => 0]);

        return $this->redirectToRoute('admin_dashboard');
    }

    private function parseDecimal(mixed $value): ?float
    {
        $value = str_replace(',', '.', trim((string) $value));
        if ($value === '' || !is_numeric($value)) {
            return null;
        }

        $number = (float) $value;
        return $number <= 99999999.99 ? round($number, 2) : null;
    }

    private function parseInteger(mixed $value): ?int
    {
        $parsed = filter_var($value, FILTER_VALIDATE_INT);
        return $parsed === false ? null : $parsed;
    }
}

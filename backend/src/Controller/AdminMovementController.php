<?php

namespace App\Controller;

use App\Security\AuthenticatedUser;
use App\Service\StockAlertService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AdminMovementController extends AbstractAdminController
{
    #[Route('/admin/mouvements', name: 'admin_movements', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $productId = max(0, (int) $request->query->get('product', 0));
        $type = (string) $request->query->get('type', '');
        $userId = max(0, (int) $request->query->get('user', 0));
        $start = trim((string) $request->query->get('start', ''));
        $end = trim((string) $request->query->get('end', ''));

        $sql = 'SELECT m.type_mouvement, m.quantite, m.date_mouvement, m.motif,
                       p.nom AS produit, p.reference, u.prenom, u.nom AS utilisateur_nom,
                       f.raison_sociale AS fournisseur
                FROM mouvement_stock m
                INNER JOIN produit p ON p.id_produit = m.id_produit
                INNER JOIN utilisateur u ON u.id_utilisateur = m.id_utilisateur
                LEFT JOIN fournisseur f ON f.id_fournisseur = m.id_fournisseur
                WHERE 1 = 1';
        $params = [];
        if ($productId > 0) {
            $sql .= ' AND m.id_produit = ?';
            $params[] = $productId;
        }
        if (in_array($type, ['entree', 'sortie'], true)) {
            $sql .= ' AND m.type_mouvement = ?';
            $params[] = $type;
        }
        if ($userId > 0) {
            $sql .= ' AND m.id_utilisateur = ?';
            $params[] = $userId;
        }
        if ($start !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
            $sql .= ' AND m.date_mouvement >= ?';
            $params[] = $start.' 00:00:00';
        }
        if ($end !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            $sql .= ' AND m.date_mouvement <= ?';
            $params[] = $end.' 23:59:59';
        }
        $sql .= ' ORDER BY m.date_mouvement DESC, m.id_mouvement DESC LIMIT 250';

        return $this->renderAdmin('admin/movements.html.twig', [
            'products' => $this->connection->fetchAllAssociative(
                'SELECT id_produit, nom, reference, stock_actuel, stock_min FROM produit WHERE actif = 1 ORDER BY nom'
            ),
            'suppliers' => $this->connection->fetchAllAssociative(
                'SELECT id_fournisseur, raison_sociale FROM fournisseur WHERE actif = 1 ORDER BY raison_sociale'
            ),
            'users' => $this->connection->fetchAllAssociative(
                'SELECT id_utilisateur, nom, prenom FROM utilisateur WHERE statut = 1 ORDER BY nom, prenom'
            ),
            'movements' => $this->connection->fetchAllAssociative($sql, $params),
            'filters' => ['product' => $productId, 'type' => $type, 'user' => $userId, 'start' => $start, 'end' => $end],
            'page_title' => 'Mouvements de stock',
            'active_section' => 'mouvements',
        ]);
    }

    #[Route('/admin/mouvements/enregistrer', name: 'admin_movement_save', methods: ['POST'])]
    public function save(Request $request, StockAlertService $stockAlerts): Response
    {
        $user = $this->getUser();
        if (!$user instanceof AuthenticatedUser) {
            throw $this->createAccessDeniedException();
        }
        $type = (string) $request->request->get('type_mouvement', '');
        if (!in_array($type, ['entree', 'sortie'], true)) {
            $this->addFlash('error', 'Type de mouvement invalide.');
            return $this->redirectToRoute('admin_movements');
        }
        if (!$this->isCsrfTokenValid('movement_'.$type, (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $productId = (int) $request->request->get('id_produit', 0);
        $quantity = filter_var($request->request->get('quantite'), FILTER_VALIDATE_INT);
        $supplierValue = (string) $request->request->get('id_fournisseur', '');
        $supplierId = $supplierValue === '' ? null : (int) $supplierValue;
        $reason = trim((string) $request->request->get('motif', ''));
        $requestedDate = trim((string) $request->request->get('date_mouvement', ''));

        if ($productId < 1 || $quantity === false || $quantity < 1 || $quantity > 2147483647) {
            $this->addFlash('error', 'Choisissez un produit et une quantité entière strictement positive.');
            return $this->redirectToRoute('admin_movements');
        }
        if ($type === 'entree') {
            if ($supplierId === null || !$this->connection->fetchOne(
                'SELECT 1 FROM fournisseur WHERE id_fournisseur = ? AND actif = 1',
                [$supplierId]
            )) {
                $this->addFlash('error', 'Choisissez un fournisseur actif pour cette entrée.');
                return $this->redirectToRoute('admin_movements');
            }
        }
        if ($type === 'sortie' && !in_array($reason, ['Vente', 'Utilisation interne'], true)) {
            $this->addFlash('error', 'Choisissez un motif de sortie valide.');
            return $this->redirectToRoute('admin_movements');
        }
        if (mb_strlen($reason) > 255) {
            $this->addFlash('error', 'Le motif ne peut pas dépasser 255 caractères.');
            return $this->redirectToRoute('admin_movements');
        }

        $movementDate = new \DateTimeImmutable();
        if ($requestedDate !== '') {
            $movementDate = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $requestedDate);
            $dateErrors = \DateTimeImmutable::getLastErrors();
            if ($movementDate === false || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
                $this->addFlash('error', 'La date du mouvement est invalide.');
                return $this->redirectToRoute('admin_movements');
            }
        }

        $saved = $this->connection->transactional(function () use (
            $productId,
            $quantity,
            $type,
            $supplierId,
            $reason,
            $movementDate,
            $user,
            $stockAlerts
        ): bool {
            $product = $this->connection->fetchAssociative(
                'SELECT nom, stock_actuel, stock_min FROM produit WHERE id_produit = ? AND actif = 1 FOR UPDATE',
                [$productId]
            );
            if ($product === false) {
                return false;
            }

            $previousStock = (int) $product['stock_actuel'];
            if ($type === 'sortie' && $quantity > $previousStock) {
                return false;
            }
            $newStock = $type === 'entree' ? $previousStock + $quantity : $previousStock - $quantity;
            if ($newStock > 2147483647) {
                return false;
            }

            $this->connection->update('produit', ['stock_actuel' => $newStock], ['id_produit' => $productId]);
            $this->connection->insert('mouvement_stock', [
                'type_mouvement' => $type,
                'quantite' => $quantity,
                'date_mouvement' => $movementDate->format('Y-m-d H:i:s'),
                'motif' => $reason !== '' ? $reason : ($type === 'entree' ? 'Réapprovisionnement' : null),
                'id_produit' => $productId,
                'id_utilisateur' => $user->getId(),
                'id_fournisseur' => $type === 'entree' ? $supplierId : null,
            ]);
            $stockAlerts->synchronize($productId, $newStock, (int) $product['stock_min']);
            $this->connection->insert('journal_audit', [
                'id_utilisateur' => $user->getId(),
                'email' => $user->getUserIdentifier(),
                'action' => $type === 'entree' ? 'stock_entry' : 'stock_exit',
                'entite' => 'mouvement_stock',
                'details' => sprintf('%s unités %s pour %s (%d → %d).', $quantity, $type, $product['nom'], $previousStock, $newStock),
            ]);

            return true;
        });

        if (!$saved) {
            $this->addFlash('error', 'Mouvement refusé : le produit est introuvable, désactivé ou le stock disponible est insuffisant. Aucun stock n’a été modifié.');
            return $this->redirectToRoute('admin_movements');
        }

        $this->addFlash('success', $type === 'entree' ? 'L’entrée de stock a été enregistrée.' : 'La sortie de stock a été enregistrée.');

        return $this->redirectToRoute('admin_movements');
    }
}

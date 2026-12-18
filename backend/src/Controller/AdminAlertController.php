<?php

namespace App\Controller;

use App\Security\AuthenticatedUser;
use App\Service\StockAlertService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AdminAlertController extends AbstractAdminController
{
    #[Route('/admin/alertes', name: 'admin_alerts', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderAdmin('admin/alerts.html.twig', [
            'alerts' => $this->connection->fetchAllAssociative(
                'SELECT p.id_produit, p.reference, p.nom, p.stock_actuel, p.stock_min,
                        c.nom AS categorie, f.raison_sociale AS fournisseur
                 FROM produit p
                 LEFT JOIN categorie c ON c.id_categorie = p.id_categorie
                 LEFT JOIN fournisseur f ON f.id_fournisseur = p.id_fournisseur
                 WHERE p.actif = 1 AND p.stock_actuel <= p.stock_min
                 ORDER BY p.stock_actuel ASC, p.stock_min DESC, p.nom'
            ),
            'history' => $this->connection->fetchAllAssociative(
                'SELECT h.quantite_entree, h.seuil_entree, h.date_debut, h.date_fin, p.nom, p.reference
                 FROM historique_alerte h
                 INNER JOIN produit p ON p.id_produit = h.id_produit
                 ORDER BY h.date_debut DESC LIMIT 100'
            ),
            'page_title' => 'Alertes de stock',
            'active_section' => 'alertes',
        ]);
    }

    #[Route('/admin/alertes/{id}/seuil', name: 'admin_alert_threshold', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function updateThreshold(int $id, Request $request, StockAlertService $stockAlerts): Response
    {
        $user = $this->getUser();
        if (!$user instanceof AuthenticatedUser) {
            throw $this->createAccessDeniedException();
        }
        if (!$this->isCsrfTokenValid('alert_threshold_'.$id, (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $threshold = filter_var($request->request->get('stock_min'), FILTER_VALIDATE_INT);
        if ($threshold === false || $threshold < 0 || $threshold > 2147483647) {
            $this->addFlash('error', 'Le seuil doit être un entier positif ou égal à zéro.');
            return $this->redirectToRoute('admin_alerts');
        }
        $saved = $this->connection->transactional(function () use ($id, $threshold, $stockAlerts, $user): bool {
            $product = $this->connection->fetchAssociative(
                'SELECT nom, stock_actuel, stock_min FROM produit WHERE id_produit = ? AND actif = 1 FOR UPDATE',
                [$id]
            );
            if ($product === false) {
                return false;
            }
            $this->connection->update('produit', ['stock_min' => $threshold], ['id_produit' => $id]);
            $stockAlerts->synchronize($id, (int) $product['stock_actuel'], $threshold);
            $this->connection->insert('journal_audit', [
                'id_utilisateur' => $user->getId(),
                'email' => $user->getUserIdentifier(),
                'action' => 'stock_threshold_updated',
                'entite' => 'produit',
                'id_entite' => $id,
                'details' => sprintf('Seuil de %s modifié de %d à %d.', $product['nom'], $product['stock_min'], $threshold),
            ]);

            return true;
        });

        $this->addFlash($saved ? 'success' : 'error', $saved ? 'Le seuil d’alerte a été mis à jour.' : 'Le produit est introuvable ou désactivé.');

        return $this->redirectToRoute('admin_alerts');
    }

    #[Route('/admin/alertes/{id}/commander', name: 'admin_alert_order', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function startOrder(int $id, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('alert_order_'.$id, (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
        $product = $this->connection->fetchAssociative(
            'SELECT id_fournisseur FROM produit WHERE id_produit = ? AND actif = 1',
            [$id]
        );
        if ($product === false) {
            $this->addFlash('error', 'Le produit est introuvable ou désactivé.');
            return $this->redirectToRoute('admin_alerts');
        }

        return $this->redirectToRoute('admin_orders', [
            'product' => $id,
            'prefill_supplier' => $product['id_fournisseur'],
        ]);
    }
}

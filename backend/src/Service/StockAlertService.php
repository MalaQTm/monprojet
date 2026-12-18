<?php

namespace App\Service;

use Doctrine\DBAL\Connection;

final class StockAlertService
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function synchronize(int $productId, int $quantity, int $threshold): void
    {
        $openAlertId = $this->connection->fetchOne(
            'SELECT id_alerte FROM historique_alerte WHERE id_produit = ? AND date_fin IS NULL ORDER BY id_alerte DESC LIMIT 1',
            [$productId]
        );

        if ($quantity <= $threshold && $openAlertId === false) {
            $this->connection->insert('historique_alerte', [
                'id_produit' => $productId,
                'quantite_entree' => $quantity,
                'seuil_entree' => $threshold,
            ]);

            $admins = $this->connection->fetchAllAssociative(
                "SELECT id_utilisateur FROM utilisateur
                 WHERE statut = 1 AND role IN ('administrateur', 'gestionnaire')"
            );
            $productName = $this->connection->fetchOne('SELECT nom FROM produit WHERE id_produit = ?', [$productId]);
            foreach ($admins as $admin) {
                $this->connection->insert('notification', [
                    'id_utilisateur' => $admin['id_utilisateur'],
                    'type' => 'stock_alert',
                    'message' => sprintf('Le produit %s a atteint son seuil de stock.', $productName),
                    'entite' => 'produit',
                    'id_entite' => $productId,
                ]);
            }
        } elseif ($quantity > $threshold && $openAlertId !== false) {
            $this->connection->executeStatement(
                'UPDATE historique_alerte SET date_fin = CURRENT_TIMESTAMP
                 WHERE id_produit = ? AND date_fin IS NULL',
                [$productId]
            );
        }
    }
}

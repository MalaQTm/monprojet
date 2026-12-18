<?php

namespace App\Service;

use App\Security\AuthenticatedUser;
use Doctrine\DBAL\Connection;

/**
 * Cycle de vie d'une commande fournisseur en 7 étapes.
 *
 * Toutes les règles sont vérifiées ici, côté serveur :
 *  - on ne passe qu'à l'étape suivante (jamais de saut ni de retour) ;
 *  - l'annulation n'est possible que tant que la commande n'est pas expédiée ;
 *  - la réception (étape 5) crée une ENTRÉE de stock par ligne, dans la même transaction.
 */
final class OrderWorkflowService
{
    public const STEPS = [
        1 => ['label' => 'Brouillon', 'icon' => 'bi-pencil-square'],
        2 => ['label' => 'Envoyée au fournisseur', 'icon' => 'bi-send'],
        3 => ['label' => 'Confirmée (en préparation)', 'icon' => 'bi-hand-thumbs-up'],
        4 => ['label' => 'Expédiée', 'icon' => 'bi-truck'],
        5 => ['label' => 'Livrée / réceptionnée', 'icon' => 'bi-box-seam'],
        6 => ['label' => 'Facturée', 'icon' => 'bi-receipt'],
        7 => ['label' => 'Payée', 'icon' => 'bi-cash-coin'],
    ];

    /** Étape « 0 » dans l'historique = annulation. */
    public const CANCELLED_STEP = 0;

    public const PAYMENT_METHODS = ['Virement bancaire', 'Chèque', 'Effet de commerce', 'Espèces'];

    public const VAT_RATE = 20.0;

    public function __construct(
        private readonly Connection $connection,
        private readonly StockAlertService $stockAlerts,
    ) {
    }

    /**
     * Crée une commande au stade « Brouillon ».
     *
     * @param array<int, array{product: int, quantity: int, price: float}> $lines lignes déjà validées
     */
    public function create(int $supplierId, array $lines, AuthenticatedUser $user): int
    {
        return $this->connection->transactional(function (Connection $connection) use ($supplierId, $lines, $user): int {
            $total = 0.0;
            foreach ($lines as $line) {
                $total += $line['quantity'] * $line['price'];
            }

            // Référence définitive calculée après l'insertion (elle dépend de l'identifiant)
            $connection->insert('commande', [
                'date_commande' => (new \DateTimeImmutable())->format('Y-m-d'),
                'montant_total' => round($total, 2),
                'statut' => 'en_attente',
                'id_utilisateur' => $supplierId,
                'reference' => 'TMP-'.bin2hex(random_bytes(8)),
                'etape' => 1,
            ]);
            $orderId = (int) $connection->lastInsertId();
            $reference = sprintf('CMD-%s-%06d', date('Y'), $orderId);
            $connection->update('commande', ['reference' => $reference], ['id_commande' => $orderId]);

            foreach ($lines as $line) {
                $connection->insert('ligne_commande', [
                    'id_commande' => $orderId,
                    'id_produit' => $line['product'],
                    'quantite' => $line['quantity'],
                    'prix_unitaire' => $line['price'],
                ]);
            }

            $this->recordStep($orderId, 1, 'Commande créée.', $user);
            $this->audit($user, 'order_created', $orderId, sprintf('Commande %s créée (%s MAD).', $reference, number_format($total, 2, ',', ' ')));

            return $orderId;
        });
    }

    /**
     * Fait passer la commande à l'étape suivante.
     *
     * @param array{comment?: string, expected_date?: string, tracking?: string, payment_method?: string} $input
     *
     * @throws \DomainException message clair à afficher à l'utilisateur
     */
    public function advance(int $orderId, int $expectedCurrentStep, array $input, AuthenticatedUser $user): int
    {
        return $this->connection->transactional(function (Connection $connection) use ($orderId, $expectedCurrentStep, $input, $user): int {
            $order = $connection->fetchAssociative(
                'SELECT id_commande, reference, etape, statut, montant_total, id_utilisateur
                 FROM commande WHERE id_commande = ? FOR UPDATE',
                [$orderId]
            );
            if ($order === false) {
                throw new \DomainException('Cette commande n’existe plus.');
            }
            if ($order['statut'] === 'annulee') {
                throw new \DomainException('Cette commande est annulée : elle ne peut plus avancer.');
            }

            $current = (int) $order['etape'];
            // Protège contre un double clic ou un onglet resté ouvert sur une ancienne étape
            if ($current !== $expectedCurrentStep) {
                throw new \DomainException('La commande a déjà changé d’étape. Rechargez la page.');
            }
            if ($current >= 7) {
                throw new \DomainException('Cette commande est déjà payée : le cycle est terminé.');
            }

            $next = $current + 1;
            $comment = trim((string) ($input['comment'] ?? ''));
            if (mb_strlen($comment) > 500) {
                throw new \DomainException('Le commentaire ne peut pas dépasser 500 caractères.');
            }

            $orderUpdate = ['etape' => $next];
            switch ($next) {
                case 3:
                    $orderUpdate['statut'] = 'validee';
                    break;

                case 4:
                    $expected = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($input['expected_date'] ?? ''));
                    if ($expected === false || $expected->format('Y-m-d') !== ($input['expected_date'] ?? '')) {
                        throw new \DomainException('Indiquez la date prévue de livraison.');
                    }
                    if ($expected < new \DateTimeImmutable('today')) {
                        throw new \DomainException('La date prévue de livraison ne peut pas être dans le passé.');
                    }
                    $tracking = trim((string) ($input['tracking'] ?? ''));
                    if (mb_strlen($tracking) > 50) {
                        throw new \DomainException('Le numéro de suivi ne peut pas dépasser 50 caractères.');
                    }
                    $orderUpdate['date_expedition_prevue'] = $expected->format('Y-m-d');
                    $delivery = ['statut' => 'expediee', 'numero_suivi' => $tracking !== '' ? $tracking : null];
                    if ($connection->fetchOne('SELECT 1 FROM livraison WHERE id_commande = ?', [$orderId])) {
                        $connection->update('livraison', $delivery, ['id_commande' => $orderId]);
                    } else {
                        $connection->insert('livraison', $delivery + ['id_commande' => $orderId]);
                    }
                    break;

                case 5:
                    $orderUpdate['statut'] = 'livree';
                    $this->receiveStock($order, $user);
                    $connection->executeStatement(
                        "UPDATE livraison SET statut = 'livree', date_livraison = CURRENT_DATE WHERE id_commande = ?",
                        [$orderId]
                    );
                    break;

                case 6:
                    if ($connection->fetchOne('SELECT 1 FROM facture WHERE id_commande = ?', [$orderId])) {
                        throw new \DomainException('Une facture existe déjà pour cette commande.');
                    }
                    $ht = (float) $order['montant_total'];
                    $connection->insert('facture', [
                        'numero' => sprintf('FAC-%s-%06d', date('Y'), $orderId),
                        'date_facture' => (new \DateTimeImmutable())->format('Y-m-d'),
                        'montant_ht' => $ht,
                        'tva' => self::VAT_RATE,
                        'montant_ttc' => round($ht * (1 + self::VAT_RATE / 100), 2),
                        'id_commande' => $orderId,
                    ]);
                    break;

                case 7:
                    $method = (string) ($input['payment_method'] ?? '');
                    if (!in_array($method, self::PAYMENT_METHODS, true)) {
                        throw new \DomainException('Choisissez un mode de paiement.');
                    }
                    $amount = $connection->fetchOne('SELECT montant_ttc FROM facture WHERE id_commande = ?', [$orderId]);
                    if ($amount === false) {
                        throw new \DomainException('La commande doit être facturée avant d’être payée.');
                    }
                    $connection->insert('paiement', [
                        'montant' => $amount,
                        'date_paiement' => (new \DateTimeImmutable())->format('Y-m-d'),
                        'methode' => $method,
                        'statut' => 'paye',
                        'id_commande' => $orderId,
                    ]);
                    break;
            }

            $connection->update('commande', $orderUpdate, ['id_commande' => $orderId]);
            $this->recordStep($orderId, $next, $comment !== '' ? $comment : null, $user);
            $this->notify($order, sprintf('Commande %s : étape « %s ».', $order['reference'], self::STEPS[$next]['label']));
            $this->audit($user, 'order_step', $orderId, sprintf('Commande %s : %s → %s.', $order['reference'], self::STEPS[$current]['label'], self::STEPS[$next]['label']));

            return $next;
        });
    }

    /**
     * @throws \DomainException
     */
    public function cancel(int $orderId, string $reason, AuthenticatedUser $user): void
    {
        $this->connection->transactional(function (Connection $connection) use ($orderId, $reason, $user): void {
            $order = $connection->fetchAssociative(
                'SELECT id_commande, reference, etape, statut, id_utilisateur FROM commande WHERE id_commande = ? FOR UPDATE',
                [$orderId]
            );
            if ($order === false) {
                throw new \DomainException('Cette commande n’existe plus.');
            }
            if ($order['statut'] === 'annulee') {
                throw new \DomainException('Cette commande est déjà annulée.');
            }
            if ((int) $order['etape'] >= 4) {
                throw new \DomainException('Une commande expédiée ne peut plus être annulée.');
            }
            $reason = trim($reason);
            if ($reason === '' || mb_strlen($reason) > 500) {
                throw new \DomainException('Indiquez le motif de l’annulation (500 caractères maximum).');
            }

            $connection->update('commande', ['statut' => 'annulee'], ['id_commande' => $orderId]);
            $this->recordStep($orderId, self::CANCELLED_STEP, $reason, $user);
            $this->notify($order, sprintf('Commande %s annulée.', $order['reference']));
            $this->audit($user, 'order_cancelled', $orderId, sprintf('Commande %s annulée : %s', $order['reference'], $reason));
        });
    }

    /**
     * Étape 5 : une entrée de stock par ligne, avec verrou sur chaque produit.
     *
     * @param array<string, mixed> $order
     */
    private function receiveStock(array $order, AuthenticatedUser $user): void
    {
        $lines = $this->connection->fetchAllAssociative(
            'SELECT id_produit, quantite FROM ligne_commande WHERE id_commande = ?',
            [$order['id_commande']]
        );
        if ($lines === []) {
            throw new \DomainException('Cette commande ne contient aucune ligne à réceptionner.');
        }
        $supplierExists = (bool) $this->connection->fetchOne(
            'SELECT 1 FROM fournisseur WHERE id_fournisseur = ?',
            [$order['id_utilisateur']]
        );

        foreach ($lines as $line) {
            $product = $this->connection->fetchAssociative(
                'SELECT stock_actuel, stock_min FROM produit WHERE id_produit = ? FOR UPDATE',
                [$line['id_produit']]
            );
            if ($product === false) {
                throw new \DomainException('Un produit de la commande n’existe plus : réception impossible.');
            }
            $newStock = (int) $product['stock_actuel'] + (int) $line['quantite'];
            $this->connection->update('produit', ['stock_actuel' => $newStock], ['id_produit' => $line['id_produit']]);
            $this->connection->insert('mouvement_stock', [
                'type_mouvement' => 'entree',
                'quantite' => (int) $line['quantite'],
                'date_mouvement' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
                'motif' => 'Réception commande #'.$order['reference'],
                'id_produit' => $line['id_produit'],
                'id_utilisateur' => $user->getId(),
                'id_fournisseur' => $supplierExists ? $order['id_utilisateur'] : null,
            ]);
            $this->stockAlerts->synchronize((int) $line['id_produit'], $newStock, (int) $product['stock_min']);
        }
    }

    private function recordStep(int $orderId, int $step, ?string $comment, AuthenticatedUser $user): void
    {
        $this->connection->insert('commande_etape_historique', [
            'id_commande' => $orderId,
            'etape' => $step,
            'commentaire' => $comment,
            'id_utilisateur' => $user->getId(),
        ]);
    }

    /**
     * Prévient les administrateurs, les gestionnaires et le fournisseur concerné.
     *
     * @param array<string, mixed> $order
     */
    private function notify(array $order, string $message): void
    {
        $recipients = $this->connection->fetchFirstColumn(
            "SELECT id_utilisateur FROM utilisateur
             WHERE statut = 1 AND (role IN ('administrateur', 'gestionnaire') OR id_utilisateur = ?)",
            [$order['id_utilisateur']]
        );
        foreach ($recipients as $recipient) {
            $this->connection->insert('notification', [
                'id_utilisateur' => $recipient,
                'type' => 'order_step',
                'message' => $message,
                'entite' => 'commande',
                'id_entite' => $order['id_commande'],
            ]);
        }
    }

    private function audit(AuthenticatedUser $user, string $action, int $orderId, string $details): void
    {
        $this->connection->insert('journal_audit', [
            'id_utilisateur' => $user->getId(),
            'email' => $user->getUserIdentifier(),
            'action' => $action,
            'entite' => 'commande',
            'id_entite' => $orderId,
            'details' => $details,
        ]);
    }
}

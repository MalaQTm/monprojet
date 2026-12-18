<?php

namespace App\Controller;

use App\Security\AuthenticatedUser;
use App\Service\OrderWorkflowService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AdminOrderController extends AbstractAdminController
{
    #[Route('/admin/commandes', name: 'admin_orders', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $supplierId = max(0, (int) $request->query->get('supplier', 0));
        $step = (string) $request->query->get('step', '');
        $start = $this->validDate((string) $request->query->get('start', ''));
        $end = $this->validDate((string) $request->query->get('end', ''));

        $sql = 'SELECT c.id_commande, c.reference, c.date_commande, c.montant_total, c.statut, c.etape,
                       COALESCE(f.raison_sociale, CONCAT(u.prenom, " ", u.nom)) AS fournisseur,
                       (SELECT COUNT(*) FROM ligne_commande l WHERE l.id_commande = c.id_commande) AS nb_lignes
                FROM commande c
                LEFT JOIN fournisseur f ON f.id_fournisseur = c.id_utilisateur
                LEFT JOIN utilisateur u ON u.id_utilisateur = c.id_utilisateur
                WHERE 1 = 1';
        $params = [];
        if ($supplierId > 0) {
            $sql .= ' AND c.id_utilisateur = ?';
            $params[] = $supplierId;
        }
        if ($step === 'annulee') {
            $sql .= " AND c.statut = 'annulee'";
        } elseif (ctype_digit($step) && isset(OrderWorkflowService::STEPS[(int) $step])) {
            $sql .= " AND c.etape = ? AND c.statut <> 'annulee'";
            $params[] = (int) $step;
        }
        if ($start !== null) {
            $sql .= ' AND c.date_commande >= ?';
            $params[] = $start;
        }
        if ($end !== null) {
            $sql .= ' AND c.date_commande <= ?';
            $params[] = $end;
        }
        $sql .= ' ORDER BY c.date_commande DESC, c.id_commande DESC LIMIT 250';

        $orders = $this->connection->fetchAllAssociative($sql, $params);

        // Pré-remplissage depuis le bouton « Commander » d'une alerte
        $prefillProduct = max(0, (int) $request->query->get('product', 0));
        $prefillSupplier = max(0, (int) $request->query->get('prefill_supplier', 0));

        return $this->renderAdmin('admin/orders.html.twig', [
            'orders' => $orders,
            'steps' => OrderWorkflowService::STEPS,
            'suppliers' => $this->connection->fetchAllAssociative(
                'SELECT id_fournisseur, raison_sociale, actif FROM fournisseur ORDER BY raison_sociale'
            ),
            'products' => $this->connection->fetchAllAssociative(
                'SELECT id_produit, reference, nom, prix_achat, id_fournisseur, stock_actuel, stock_min
                 FROM produit WHERE actif = 1 ORDER BY nom'
            ),
            'summary' => $this->connection->fetchAssociative(
                "SELECT
                    SUM(statut <> 'annulee' AND etape < 5) AS en_cours,
                    SUM(statut <> 'annulee' AND etape = 4) AS expediees,
                    SUM(statut <> 'annulee' AND etape IN (5, 6)) AS a_payer,
                    COALESCE(SUM(CASE WHEN statut <> 'annulee' THEN montant_total END), 0) AS montant
                 FROM commande"
            ),
            'filters' => ['supplier' => $supplierId, 'step' => $step, 'start' => $start ?? '', 'end' => $end ?? ''],
            'prefill' => ['product' => $prefillProduct, 'supplier' => $prefillSupplier],
            'page_title' => 'Commandes',
            'active_section' => 'commandes',
        ]);
    }

    #[Route('/admin/commandes/creer', name: 'admin_order_create', methods: ['POST'])]
    public function create(Request $request, OrderWorkflowService $workflow): Response
    {
        $user = $this->currentUser();
        if (!$this->isCsrfTokenValid('order_create', (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $supplierId = (int) $request->request->get('id_fournisseur', 0);
        $products = $request->request->all('produit');
        $quantities = $request->request->all('quantite');
        $prices = $request->request->all('prix_unitaire');

        $errors = [];
        if ($supplierId < 1 || !$this->connection->fetchOne(
            'SELECT 1 FROM fournisseur WHERE id_fournisseur = ? AND actif = 1',
            [$supplierId]
        )) {
            $errors[] = 'Choisissez un fournisseur actif.';
        }

        // Fusionne les lignes d'un même produit (une seule ligne par produit dans ligne_commande)
        $lines = [];
        foreach ($products as $index => $productValue) {
            $productId = (int) $productValue;
            if ($productId < 1) {
                continue;
            }
            $quantity = filter_var($quantities[$index] ?? null, FILTER_VALIDATE_INT);
            $price = $this->parseDecimal($prices[$index] ?? null);
            if ($quantity === false || $quantity < 1 || $quantity > 1000000) {
                $errors[] = 'Chaque quantité doit être un entier strictement positif.';
                continue;
            }
            if ($price === null || $price < 0) {
                $errors[] = 'Chaque prix unitaire doit être un nombre positif ou nul.';
                continue;
            }
            if (isset($lines[$productId])) {
                if ($lines[$productId]['price'] !== $price) {
                    $errors[] = 'Un même produit apparaît deux fois avec des prix différents.';
                }
                $lines[$productId]['quantity'] += $quantity;
            } else {
                $lines[$productId] = ['product' => $productId, 'quantity' => $quantity, 'price' => $price];
            }
        }
        if ($lines === []) {
            $errors[] = 'Ajoutez au moins une ligne de commande.';
        } else {
            $known = $this->connection->fetchFirstColumn(
                'SELECT id_produit FROM produit WHERE actif = 1 AND id_produit IN (?)',
                [array_keys($lines)],
                [\Doctrine\DBAL\ArrayParameterType::INTEGER]
            );
            if (count($known) !== count($lines)) {
                $errors[] = 'Un des produits choisis est introuvable ou désactivé.';
            }
        }

        if ($errors !== []) {
            foreach (array_unique($errors) as $error) {
                $this->addFlash('error', $error);
            }
            return $this->redirectToRoute('admin_orders');
        }

        $orderId = $workflow->create($supplierId, array_values($lines), $user);
        $this->addFlash('success', 'La commande a été créée en brouillon. Envoyez-la au fournisseur quand elle est prête.');

        return $this->redirectToRoute('admin_order_show', ['id' => $orderId]);
    }

    #[Route('/admin/commandes/{id}', name: 'admin_order_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): Response
    {
        $order = $this->connection->fetchAssociative(
            'SELECT c.*, f.raison_sociale, f.ice, f.telephone, f.email_professionnel, f.ville, f.personne_contact
             FROM commande c
             LEFT JOIN fournisseur f ON f.id_fournisseur = c.id_utilisateur
             WHERE c.id_commande = ?',
            [$id]
        );
        if ($order === false) {
            throw $this->createNotFoundException('Commande introuvable.');
        }

        // Dernière date connue pour chaque étape (le stepper l'affiche sous chaque pastille)
        $history = $this->connection->fetchAllAssociative(
            'SELECT h.etape, h.commentaire, h.date_etape, u.prenom, u.nom
             FROM commande_etape_historique h
             LEFT JOIN utilisateur u ON u.id_utilisateur = h.id_utilisateur
             WHERE h.id_commande = ?
             ORDER BY h.date_etape ASC, h.id_etape ASC',
            [$id]
        );
        $stepDates = [];
        foreach ($history as $item) {
            $stepDates[(int) $item['etape']] = $item;
        }

        return $this->renderAdmin('admin/order_show.html.twig', [
            'order' => $order,
            'lines' => $this->connection->fetchAllAssociative(
                'SELECT l.quantite, l.prix_unitaire, p.nom, p.reference, p.stock_actuel
                 FROM ligne_commande l INNER JOIN produit p ON p.id_produit = l.id_produit
                 WHERE l.id_commande = ? ORDER BY p.nom',
                [$id]
            ),
            'delivery' => $this->connection->fetchAssociative('SELECT * FROM livraison WHERE id_commande = ? ORDER BY id_livraison DESC LIMIT 1', [$id]),
            'invoice' => $this->connection->fetchAssociative('SELECT * FROM facture WHERE id_commande = ? ORDER BY id_facture DESC LIMIT 1', [$id]),
            'payments' => $this->connection->fetchAllAssociative('SELECT * FROM paiement WHERE id_commande = ? ORDER BY date_paiement', [$id]),
            'history' => array_reverse($history),
            'step_dates' => $stepDates,
            'steps' => OrderWorkflowService::STEPS,
            'payment_methods' => OrderWorkflowService::PAYMENT_METHODS,
            'vat_rate' => OrderWorkflowService::VAT_RATE,
            'page_title' => 'Commande '.$order['reference'],
            'active_section' => 'commandes',
        ]);
    }

    #[Route('/admin/commandes/{id}/etape', name: 'admin_order_advance', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function advance(int $id, Request $request, OrderWorkflowService $workflow): Response
    {
        $user = $this->currentUser();
        if (!$this->isCsrfTokenValid('order_advance_'.$id, (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $next = $workflow->advance($id, (int) $request->request->get('etape_actuelle', 0), [
                'comment' => (string) $request->request->get('commentaire', ''),
                'expected_date' => (string) $request->request->get('date_expedition_prevue', ''),
                'tracking' => (string) $request->request->get('numero_suivi', ''),
                'payment_method' => (string) $request->request->get('methode', ''),
            ], $user);
            $message = sprintf('Étape « %s » enregistrée.', OrderWorkflowService::STEPS[$next]['label']);
            if ($next === 5) {
                $message .= ' Le stock a été mis à jour avec les quantités reçues.';
            }
            $this->addFlash('success', $message);
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('admin_order_show', ['id' => $id]);
    }

    #[Route('/admin/commandes/{id}/annuler', name: 'admin_order_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function cancel(int $id, Request $request, OrderWorkflowService $workflow): Response
    {
        $user = $this->currentUser();
        if (!$this->isCsrfTokenValid('order_cancel_'.$id, (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $workflow->cancel($id, (string) $request->request->get('motif', ''), $user);
            $this->addFlash('success', 'La commande a été annulée.');
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('admin_order_show', ['id' => $id]);
    }

    private function currentUser(): AuthenticatedUser
    {
        $user = $this->getUser();
        if (!$user instanceof AuthenticatedUser) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    private function validDate(string $value): ?string
    {
        $value = trim($value);
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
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
}

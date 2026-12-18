<?php

namespace App\Controller;

use App\Security\AuthenticatedUser;
use App\Service\OrderWorkflowService;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;

final class AdminReportController extends AbstractAdminController
{
    private const REPORTS = [
        'inventaire' => ['title' => 'Inventaire du stock', 'period' => false],
        'mouvements' => ['title' => 'Mouvements de stock', 'period' => true],
        'alertes' => ['title' => 'Alertes de stock', 'period' => false],
        'commandes' => ['title' => 'Commandes fournisseurs', 'period' => true],
    ];

    #[Route('/admin/rapports', name: 'admin_reports', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderAdmin('admin/reports.html.twig', [
            'reports' => self::REPORTS,
            'default_start' => (new \DateTimeImmutable('-30 days'))->format('Y-m-d'),
            'default_end' => (new \DateTimeImmutable())->format('Y-m-d'),
            'overview' => $this->connection->fetchAssociative(
                "SELECT
                    (SELECT COALESCE(SUM(stock_actuel * prix_achat), 0) FROM produit WHERE actif = 1) AS stock_value,
                    (SELECT COUNT(*) FROM produit WHERE actif = 1) AS products,
                    (SELECT COUNT(*) FROM mouvement_stock WHERE date_mouvement >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')) AS movements_month,
                    (SELECT COUNT(*) FROM produit WHERE actif = 1 AND stock_actuel <= stock_min) AS alerts,
                    (SELECT COUNT(*) FROM commande WHERE date_commande >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')) AS orders_month"
            ),
            'exports' => $this->connection->fetchAllAssociative(
                'SELECT e.nom_fichier, e.format, e.date_export, u.prenom, u.nom
                 FROM historique_export e
                 LEFT JOIN utilisateur u ON u.id_utilisateur = e.id_admin
                 ORDER BY e.id_export DESC LIMIT 10'
            ),
            'page_title' => 'Rapports & export Excel',
            'active_section' => 'rapports',
        ]);
    }

    #[Route('/admin/rapports/export/{type}', name: 'admin_report_export', requirements: ['type' => 'inventaire|mouvements|alertes|commandes'], methods: ['GET'])]
    public function export(string $type, Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof AuthenticatedUser) {
            throw $this->createAccessDeniedException();
        }

        $start = $this->validDate((string) $request->query->get('start', ''));
        $end = $this->validDate((string) $request->query->get('end', ''));
        if (self::REPORTS[$type]['period']) {
            $start ??= (new \DateTimeImmutable('-30 days'))->format('Y-m-d');
            $end ??= (new \DateTimeImmutable())->format('Y-m-d');
            if ($start > $end) {
                $this->addFlash('error', 'La date de début doit précéder la date de fin.');
                return $this->redirectToRoute('admin_reports');
            }
        }

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator('TechnoPlus')->setTitle(self::REPORTS[$type]['title']);
        $sheet = $spreadsheet->getActiveSheet();
        $subtitle = self::REPORTS[$type]['period']
            ? sprintf('Période du %s au %s', $this->frDate($start), $this->frDate($end))
            : 'État au '.date('d/m/Y H:i');

        match ($type) {
            'inventaire' => $this->inventorySheet($sheet, $subtitle),
            'mouvements' => $this->movementSheet($sheet, $subtitle, $start, $end),
            'alertes' => $this->alertSheets($spreadsheet, $subtitle),
            'commandes' => $this->orderSheet($sheet, $subtitle, $start, $end),
        };
        $spreadsheet->setActiveSheetIndex(0);

        $fileName = sprintf('technoplus_%s_%s.xlsx', $type, date('Ymd_His'));
        $this->recordExport($user, $fileName, $type, $request);

        $response = new StreamedResponse(static function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        });
        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $fileName));
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    private function inventorySheet(Worksheet $sheet, string $subtitle): void
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT p.reference, p.nom, c.nom AS categorie, f.raison_sociale, p.prix_achat, p.prix,
                    p.stock_actuel, p.stock_min
             FROM produit p
             INNER JOIN categorie c ON c.id_categorie = p.id_categorie
             LEFT JOIN fournisseur f ON f.id_fournisseur = p.id_fournisseur
             WHERE p.actif = 1 ORDER BY c.nom, p.nom'
        );
        $data = array_map(fn (array $r): array => [
            $r['reference'], $r['nom'], $r['categorie'], $r['raison_sociale'] ?? '—',
            (float) $r['prix_achat'], (float) $r['prix'], (int) $r['stock_actuel'], (int) $r['stock_min'],
            $this->stockStatus((int) $r['stock_actuel'], (int) $r['stock_min']),
            (int) $r['stock_actuel'] * (float) $r['prix_achat'],
        ], $rows);

        $last = $this->writeTable($sheet, 'Inventaire', 'Inventaire du stock', $subtitle,
            ['Référence', 'Produit', 'Catégorie', 'Fournisseur', 'Prix d’achat (MAD)', 'Prix de vente (MAD)', 'Quantité', 'Seuil', 'Statut', 'Valeur du stock (MAD)'],
            $data, ['E', 'F', 'J']);
        $this->totalRow($sheet, $last, 'I', 'J', 'Valeur totale');
    }

    private function movementSheet(Worksheet $sheet, string $subtitle, string $start, string $end): void
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT m.date_mouvement, m.type_mouvement, p.reference, p.nom, m.quantite,
                    f.raison_sociale, u.prenom, u.nom AS utilisateur, m.motif
             FROM mouvement_stock m
             INNER JOIN produit p ON p.id_produit = m.id_produit
             INNER JOIN utilisateur u ON u.id_utilisateur = m.id_utilisateur
             LEFT JOIN fournisseur f ON f.id_fournisseur = m.id_fournisseur
             WHERE m.date_mouvement BETWEEN ? AND ?
             ORDER BY m.date_mouvement DESC, m.id_mouvement DESC',
            [$start.' 00:00:00', $end.' 23:59:59']
        );
        $data = array_map(fn (array $r): array => [
            date('d/m/Y H:i', strtotime($r['date_mouvement'])),
            $r['type_mouvement'] === 'entree' ? 'Entrée' : 'Sortie',
            $r['reference'], $r['nom'], (int) $r['quantite'], $r['raison_sociale'] ?? '—',
            trim($r['prenom'].' '.$r['utilisateur']), $r['motif'] ?? '',
        ], $rows);

        $this->writeTable($sheet, 'Mouvements', 'Mouvements de stock', $subtitle,
            ['Date', 'Type', 'Référence', 'Produit', 'Quantité', 'Fournisseur', 'Utilisateur', 'Motif'], $data);
    }

    private function alertSheets(Spreadsheet $spreadsheet, string $subtitle): void
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT p.reference, p.nom, c.nom AS categorie, f.raison_sociale, p.stock_actuel, p.stock_min
             FROM produit p
             LEFT JOIN categorie c ON c.id_categorie = p.id_categorie
             LEFT JOIN fournisseur f ON f.id_fournisseur = p.id_fournisseur
             WHERE p.actif = 1 AND p.stock_actuel <= p.stock_min
             ORDER BY p.stock_actuel ASC, p.stock_min DESC'
        );
        $data = array_map(function (array $r): array {
            $qty = (int) $r['stock_actuel'];
            $min = (int) $r['stock_min'];
            $level = $qty === 0 ? 'Rupture' : ($min > 0 && $qty * 2 <= $min ? 'Critique' : 'Faible');

            return [$level, $r['reference'], $r['nom'], $r['categorie'] ?? '—', $r['raison_sociale'] ?? '—', $qty, $min, max(0, $min - $qty)];
        }, $rows);
        $this->writeTable($spreadsheet->getActiveSheet(), 'Alertes actives', 'Alertes de stock actives', $subtitle,
            ['Niveau', 'Référence', 'Produit', 'Catégorie', 'Fournisseur', 'Quantité', 'Seuil', 'Manque'], $data);

        $history = $this->connection->fetchAllAssociative(
            'SELECT p.reference, p.nom, h.quantite_entree, h.seuil_entree, h.date_debut, h.date_fin
             FROM historique_alerte h INNER JOIN produit p ON p.id_produit = h.id_produit
             ORDER BY h.date_debut DESC'
        );
        $historyData = array_map(fn (array $r): array => [
            $r['reference'], $r['nom'], (int) $r['quantite_entree'], (int) $r['seuil_entree'],
            date('d/m/Y H:i', strtotime($r['date_debut'])),
            $r['date_fin'] ? date('d/m/Y H:i', strtotime($r['date_fin'])) : '—',
            $r['date_fin'] ? 'Résolue' : 'Active',
        ], $history);
        $this->writeTable($spreadsheet->createSheet(), 'Historique', 'Historique des alertes', $subtitle,
            ['Référence', 'Produit', 'Stock au déclenchement', 'Seuil au déclenchement', 'Début', 'Résolution', 'État'], $historyData);
    }

    private function orderSheet(Worksheet $sheet, string $subtitle, string $start, string $end): void
    {
        $rows = $this->connection->fetchAllAssociative(
            "SELECT c.reference, c.date_commande, c.etape, c.statut, c.montant_total,
                    f.raison_sociale, fa.montant_ttc,
                    (SELECT COALESCE(SUM(pa.montant), 0) FROM paiement pa WHERE pa.id_commande = c.id_commande AND pa.statut = 'paye') AS paye
             FROM commande c
             LEFT JOIN fournisseur f ON f.id_fournisseur = c.id_utilisateur
             LEFT JOIN facture fa ON fa.id_commande = c.id_commande
             WHERE c.date_commande BETWEEN ? AND ?
             ORDER BY c.date_commande DESC, c.id_commande DESC",
            [$start, $end]
        );
        $data = array_map(fn (array $r): array => [
            $r['reference'], date('d/m/Y', strtotime($r['date_commande'])), $r['raison_sociale'] ?? '—',
            $r['statut'] === 'annulee' ? 'Annulée' : $r['etape'].'/7 — '.OrderWorkflowService::STEPS[(int) $r['etape']]['label'],
            (float) $r['montant_total'], $r['montant_ttc'] !== null ? (float) $r['montant_ttc'] : '—', (float) $r['paye'],
        ], $rows);

        $last = $this->writeTable($sheet, 'Commandes', 'Commandes fournisseurs', $subtitle,
            ['Référence', 'Date', 'Fournisseur', 'Étape', 'Montant HT (MAD)', 'Facture TTC (MAD)', 'Payé (MAD)'],
            $data, ['E', 'F', 'G']);
        $this->totalRow($sheet, $last, 'D', 'E', 'Total HT');
    }

    /**
     * Écrit un titre, un sous-titre, l'en-tête stylé et les lignes. Retourne la dernière ligne écrite.
     *
     * @param list<string>       $headers
     * @param list<list<mixed>>  $rows
     * @param list<string>       $moneyColumns
     */
    private function writeTable(Worksheet $sheet, string $sheetTitle, string $title, string $subtitle, array $headers, array $rows, array $moneyColumns = []): int
    {
        $sheet->setTitle($sheetTitle);
        $lastColumn = Coordinate::stringFromColumnIndex(count($headers));

        $sheet->setCellValue('A1', 'TechnoPlus — '.$title);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(15)->getColor()->setRGB('0D1C42');
        $sheet->setCellValue('A2', $subtitle.' · '.count($rows).' ligne(s)');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('22396F');

        $sheet->fromArray($headers, null, 'A4');
        $header = $sheet->getStyle('A4:'.$lastColumn.'4');
        $header->getFont()->setBold(true)->getColor()->setRGB('FCF1D0');
        $header->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0D1C42');
        $header->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $sheet->getRowDimension(4)->setRowHeight(30);

        if ($rows !== []) {
            foreach ($rows as $offset => $values) {
                foreach (array_values($values) as $index => $value) {
                    $cell = Coordinate::stringFromColumnIndex($index + 1).(5 + $offset);
                    if (is_string($value)) {
                        // Toujours du texte : une valeur commençant par « = » ne devient jamais une formule
                        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
                    } else {
                        $sheet->setCellValue($cell, $value);
                    }
                }
            }
        } else {
            $sheet->setCellValue('A5', 'Aucune donnée pour cette sélection.');
        }
        $lastRow = max(5, 4 + count($rows));

        for ($row = 5; $row <= $lastRow; ++$row) {
            if ($row % 2 === 0) {
                $sheet->getStyle('A'.$row.':'.$lastColumn.$row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F4F6FB');
            }
        }
        foreach ($moneyColumns as $column) {
            $sheet->getStyle($column.'5:'.$column.($lastRow + 1))->getNumberFormat()->setFormatCode('#,##0.00');
        }
        for ($i = 1; $i <= count($headers); ++$i) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }
        $sheet->setAutoFilter('A4:'.$lastColumn.$lastRow);
        $sheet->freezePane('A5');

        return $lastRow;
    }

    private function totalRow(Worksheet $sheet, int $lastRow, string $labelColumn, string $sumColumn, string $label): void
    {
        $row = $lastRow + 1;
        $sheet->setCellValue($labelColumn.$row, $label);
        $sheet->setCellValue($sumColumn.$row, sprintf('=SUM(%1$s5:%1$s%2$d)', $sumColumn, $lastRow));
        $sheet->getStyle($labelColumn.$row.':'.$sumColumn.$row)->getFont()->setBold(true);
    }

    private function recordExport(AuthenticatedUser $user, string $fileName, string $type, Request $request): void
    {
        // historique_export.id_admin référence la table administrateur
        if ($this->connection->fetchOne('SELECT 1 FROM administrateur WHERE id_admin = ?', [$user->getId()])) {
            $this->connection->insert('historique_export', [
                'nom_fichier' => $fileName,
                'format' => 'xlsx',
                'id_admin' => $user->getId(),
            ]);
        }
        $this->connection->insert('journal_audit', [
            'id_utilisateur' => $user->getId(),
            'email' => $user->getUserIdentifier(),
            'action' => 'report_exported',
            'entite' => 'rapport',
            'details' => sprintf('Export Excel « %s » (%s).', self::REPORTS[$type]['title'], $fileName),
            'adresse_ip' => $request->getClientIp(),
        ]);
    }

    private function stockStatus(int $quantity, int $threshold): string
    {
        return $quantity === 0 ? 'Rupture' : ($quantity <= $threshold ? 'Faible' : 'OK');
    }

    private function validDate(string $value): ?string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', trim($value));

        return $date !== false && $date->format('Y-m-d') === trim($value) ? $date->format('Y-m-d') : null;
    }

    private function frDate(string $date): string
    {
        return (new \DateTimeImmutable($date))->format('d/m/Y');
    }
}

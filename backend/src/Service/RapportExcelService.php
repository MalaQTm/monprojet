<?php

namespace App\Service;

use App\Entity\HistoriqueExport;
use App\Entity\Mouvement;
use App\Entity\Utilisateur;
use App\Repository\MouvementRepository;
use App\Repository\ProduitRepository;
use Doctrine\ORM\EntityManagerInterface;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Génération des rapports Excel (.xlsx) — section 5.1 du cahier des charges.
 */
class RapportExcelService
{
    public const TYPES = [
        'etat_stock' => 'État du stock des produits',
        'mouvements' => 'Historique des mouvements de stock',
        'entrees' => 'Entrées de stock',
        'sorties' => 'Sorties de stock',
        'alertes' => 'Produits en stock faible',
    ];

    /** Types de rapports qui dépendent d'une période. */
    public const TYPES_AVEC_PERIODE = ['mouvements', 'entrees', 'sorties'];

    private const COULEUR_ENTETE = '1E3A8A';

    public function __construct(
        private readonly ProduitRepository $produits,
        private readonly MouvementRepository $mouvements,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * Génère le fichier, l'enregistre dans l'historique des exports et renvoie son chemin temporaire.
     *
     * @return array{chemin: string, nomFichier: string, lignes: int}
     */
    public function generer(string $type, ?\DateTimeImmutable $debut, ?\DateTimeImmutable $fin, Utilisateur $utilisateur): array
    {
        if (!isset(self::TYPES[$type])) {
            throw new \InvalidArgumentException('Type de rapport inconnu.');
        }
        $avecPeriode = in_array($type, self::TYPES_AVEC_PERIODE, true);
        if (!$avecPeriode) {
            $debut = $fin = null;
        }

        $classeur = new Spreadsheet();
        $classeur->getProperties()
            ->setCreator('TechnoPlus — '.$utilisateur->getNom())
            ->setTitle(self::TYPES[$type])
            ->setCompany('TechnoPlus');
        $feuille = $classeur->getActiveSheet();
        $feuille->setTitle(mb_substr(self::TYPES[$type], 0, 31));

        [$entetes, $lignes, $formats, $totaux] = match ($type) {
            'etat_stock' => $this->donneesEtatStock(false),
            'alertes' => $this->donneesEtatStock(true),
            'mouvements' => $this->donneesMouvements(null, $debut, $fin),
            'entrees' => $this->donneesMouvements(Mouvement::TYPE_ENTREE, $debut, $fin),
            'sorties' => $this->donneesMouvements(Mouvement::TYPE_SORTIE, $debut, $fin),
        };

        $nbColonnes = count($entetes);
        $derniereColonne = Coordinate::stringFromColumnIndex($nbColonnes);

        // En-tête du rapport
        $feuille->setCellValue('A1', 'TechnoPlus — '.self::TYPES[$type]);
        $feuille->mergeCells("A1:{$derniereColonne}1");
        $feuille->getStyle('A1')->getFont()->setBold(true)->setSize(15)->getColor()->setRGB(self::COULEUR_ENTETE);
        $periode = $avecPeriode
            ? sprintf('Période : du %s au %s', $debut?->format('d/m/Y') ?? 'début', $fin?->format('d/m/Y') ?? (new \DateTimeImmutable())->format('d/m/Y'))
            : 'Situation au '.(new \DateTimeImmutable())->format('d/m/Y à H:i');
        $feuille->setCellValue('A2', $periode.'   •   Généré par '.$utilisateur->getNom().' le '.(new \DateTimeImmutable())->format('d/m/Y H:i'));
        $feuille->mergeCells("A2:{$derniereColonne}2");
        $feuille->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('555555');

        // Tableau
        $ligneEntete = 4;
        $feuille->fromArray($entetes, null, 'A'.$ligneEntete);
        $styleEntete = $feuille->getStyle("A{$ligneEntete}:{$derniereColonne}{$ligneEntete}");
        $styleEntete->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $styleEntete->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COULEUR_ENTETE);
        $styleEntete->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $feuille->getRowDimension($ligneEntete)->setRowHeight(22);

        if ($lignes !== []) {
            $feuille->fromArray($lignes, null, 'A'.($ligneEntete + 1), true);
        }
        $derniereLigne = $ligneEntete + max(1, count($lignes));

        if ($lignes === []) {
            $feuille->setCellValue('A'.($ligneEntete + 1), 'Aucune donnée pour les critères sélectionnés.');
            $feuille->mergeCells(sprintf('A%d:%s%d', $ligneEntete + 1, $derniereColonne, $ligneEntete + 1));
        } else {
            // Lignes alternées
            for ($l = $ligneEntete + 1; $l <= $derniereLigne; ++$l) {
                if (($l - $ligneEntete) % 2 === 0) {
                    $feuille->getStyle("A{$l}:{$derniereColonne}{$l}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
                }
            }
            foreach ($formats as $index => $format) {
                $col = Coordinate::stringFromColumnIndex($index + 1);
                $feuille->getStyle(sprintf('%s%d:%s%d', $col, $ligneEntete + 1, $col, $derniereLigne + 1))->getNumberFormat()->setFormatCode($format);
            }
            $feuille->setAutoFilter("A{$ligneEntete}:{$derniereColonne}{$derniereLigne}");
        }

        $feuille->getStyle("A{$ligneEntete}:{$derniereColonne}{$derniereLigne}")
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        // Ligne de totaux
        if ($lignes !== [] && $totaux !== []) {
            $ligneTotal = $derniereLigne + 1;
            $feuille->setCellValue('A'.$ligneTotal, 'TOTAL');
            foreach ($totaux as $index) {
                $col = Coordinate::stringFromColumnIndex($index + 1);
                $feuille->setCellValue($col.$ligneTotal, sprintf('=SUBTOTAL(9,%s%d:%s%d)', $col, $ligneEntete + 1, $col, $derniereLigne));
            }
            $styleTotal = $feuille->getStyle("A{$ligneTotal}:{$derniereColonne}{$ligneTotal}");
            $styleTotal->getFont()->setBold(true);
            $styleTotal->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
        }

        for ($i = 1; $i <= $nbColonnes; ++$i) {
            $feuille->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }
        $feuille->freezePane('A'.($ligneEntete + 1));
        $feuille->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)->setFitToWidth(1)->setFitToHeight(0);

        $nomFichier = sprintf('technoplus_%s_%s.xlsx', $type, (new \DateTimeImmutable())->format('Ymd_His'));
        $chemin = tempnam(sys_get_temp_dir(), 'tp_xlsx_');
        (new Xlsx($classeur))->save($chemin);
        $classeur->disconnectWorksheets();

        $historique = (new HistoriqueExport())
            ->setUtilisateur($utilisateur)
            ->setNomFichier($nomFichier)
            ->setFormat('xlsx')
            ->setTypeRapport($type)
            ->setDateDebut($debut)
            ->setDateFin($fin)
            ->setNombreLignes(count($lignes));
        $this->em->persist($historique);
        $this->em->flush();

        return ['chemin' => $chemin, 'nomFichier' => $nomFichier, 'lignes' => count($lignes)];
    }

    /** @return array{0: string[], 1: array<int, array<int, mixed>>, 2: array<int, string>, 3: int[]} */
    private function donneesEtatStock(bool $alertesSeulement): array
    {
        $entetes = ['Référence', 'Produit', 'Catégorie', 'Fournisseur', 'Prix achat (DH)', 'Prix vente (DH)', 'Quantité', 'Seuil d\'alerte', 'Valeur du stock (DH)', 'État', 'Statut'];
        $produits = $alertesSeulement ? $this->produits->findEnAlerte() : $this->produits->findPourRapport();
        $lignes = [];
        foreach ($produits as $p) {
            $lignes[] = [
                $p->getReference(),
                $p->getNom(),
                $p->getCategorie()?->getNom(),
                $p->getFournisseur()?->getNomEntreprise() ?? '—',
                (float) $p->getPrixAchat(),
                (float) $p->getPrixVente(),
                (int) $p->getQuantite(),
                (int) $p->getSeuilAlerte(),
                $p->getValeurStock(),
                $p->isEnRupture() ? 'Rupture' : ($p->isEnAlerte() ? 'Stock faible' : 'Normal'),
                $p->isActif() ? 'Actif' : 'Désactivé',
            ];
        }

        return [$entetes, $lignes, [4 => '#,##0.00', 5 => '#,##0.00', 6 => '0', 7 => '0', 8 => '#,##0.00'], [6, 8]];
    }

    /** @return array{0: string[], 1: array<int, array<int, mixed>>, 2: array<int, string>, 3: int[]} */
    private function donneesMouvements(?string $type, ?\DateTimeImmutable $debut, ?\DateTimeImmutable $fin): array
    {
        $entetes = ['N°', 'Date', 'Type', 'Référence', 'Produit', 'Quantité', 'Stock avant', 'Stock après', 'Motif', 'Fournisseur', 'Utilisateur'];
        $mouvements = $this->mouvements->filtrerQB(null, $type, $debut, $fin)->getQuery()->getResult();
        $lignes = [];
        foreach ($mouvements as $m) {
            $lignes[] = [
                $m->getId(),
                $m->getDateMouvement()->format('d/m/Y H:i'),
                $m->getTypeLibelle(),
                $m->getProduit()->getReference(),
                $m->getProduit()->getNom(),
                $m->getQuantite(),
                $m->getStockAvant(),
                $m->getStockApres(),
                $m->getMotif() ?? '—',
                $m->getFournisseur()?->getNomEntreprise() ?? '—',
                $m->getUtilisateur()->getNom(),
            ];
        }

        return [$entetes, $lignes, [5 => '0', 6 => '0', 7 => '0'], $type !== null ? [5] : []];
    }
}

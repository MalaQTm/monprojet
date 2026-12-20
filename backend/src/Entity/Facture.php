<?php

namespace App\Entity;

use App\Repository\FactureRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Facture fournisseur générée à la réception d'une commande.
 */
#[ORM\Entity(repositoryClass: FactureRepository::class)]
#[ORM\Table(name: 'facture')]
class Facture
{
    public const TAUX_TVA = 20.0;

    public const STATUT_IMPAYEE = 'impayee';
    public const STATUT_PARTIELLE = 'partiellement_payee';
    public const STATUT_PAYEE = 'payee';

    public const STATUTS = [
        self::STATUT_IMPAYEE => 'Impayée',
        self::STATUT_PARTIELLE => 'Partiellement payée',
        self::STATUT_PAYEE => 'Payée',
    ];

    public const COULEURS = [
        self::STATUT_IMPAYEE => 'danger',
        self::STATUT_PARTIELLE => 'warning',
        self::STATUT_PAYEE => 'success',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_facture')]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'factures')]
    #[ORM\JoinColumn(name: 'id_commande', referencedColumnName: 'id_commande', nullable: false, onDelete: 'RESTRICT')]
    private ?Commande $commande = null;

    #[ORM\Column(name: 'numero_facture', length: 30, unique: true)]
    private ?string $numeroFacture = null;

    #[ORM\Column(name: 'date_facture', type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $dateFacture;

    #[ORM\Column(name: 'montant_ht', type: Types::DECIMAL, precision: 12, scale: 2)]
    private string $montantHt = '0.00';

    /** Montant de la TVA. */
    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    private string $tva = '0.00';

    #[ORM\Column(name: 'montant_ttc', type: Types::DECIMAL, precision: 12, scale: 2)]
    private string $montantTtc = '0.00';

    #[ORM\Column(length: 25)]
    private string $statut = self::STATUT_IMPAYEE;

    public function __construct()
    {
        $this->dateFacture = new \DateTimeImmutable('today');
    }

    public function getId(): ?int { return $this->id; }

    public function getCommande(): ?Commande { return $this->commande; }
    public function setCommande(Commande $commande): static { $this->commande = $commande; return $this; }

    public function getNumeroFacture(): ?string { return $this->numeroFacture; }
    public function setNumeroFacture(string $numero): static { $this->numeroFacture = $numero; return $this; }

    public function getDateFacture(): \DateTimeImmutable { return $this->dateFacture; }
    public function setDateFacture(\DateTimeImmutable $date): static { $this->dateFacture = $date; return $this; }

    public function getMontantHt(): string { return $this->montantHt; }
    public function getTva(): string { return $this->tva; }
    public function getMontantTtc(): string { return $this->montantTtc; }

    public function calculerMontants(float $montantHt): void
    {
        $tva = round($montantHt * self::TAUX_TVA / 100, 2);
        $this->montantHt = number_format($montantHt, 2, '.', '');
        $this->tva = number_format($tva, 2, '.', '');
        $this->montantTtc = number_format($montantHt + $tva, 2, '.', '');
    }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): static { $this->statut = $statut; return $this; }
    public function getStatutLibelle(): string { return self::STATUTS[$this->statut] ?? $this->statut; }
    public function getStatutCouleur(): string { return self::COULEURS[$this->statut] ?? 'secondary'; }
}

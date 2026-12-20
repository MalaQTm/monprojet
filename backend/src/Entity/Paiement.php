<?php

namespace App\Entity;

use App\Repository\PaiementRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Paiement effectué par TechnoPlus à un fournisseur pour une commande (suivi interne, sans paiement en ligne).
 */
#[ORM\Entity(repositoryClass: PaiementRepository::class)]
#[ORM\Table(name: 'paiement')]
class Paiement
{
    public const MODES = [
        'virement' => 'Virement bancaire',
        'cheque' => 'Chèque',
        'especes' => 'Espèces',
        'effet' => 'Effet de commerce',
    ];

    public const STATUT_VALIDE = 'valide';

    public const STATUTS = [
        self::STATUT_VALIDE => 'Validé',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_paiement')]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'id_fournisseur', referencedColumnName: 'id_fournisseur', nullable: false, onDelete: 'RESTRICT')]
    private ?Fournisseur $fournisseur = null;

    #[ORM\ManyToOne(inversedBy: 'paiements')]
    #[ORM\JoinColumn(name: 'id_commande', referencedColumnName: 'id_commande', nullable: false, onDelete: 'RESTRICT')]
    private ?Commande $commande = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    #[Assert\NotBlank(message: 'Le montant est obligatoire.')]
    #[Assert\Positive(message: 'Le montant doit être strictement positif.')]
    private ?string $montant = null;

    #[ORM\Column(name: 'date_paiement', type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull(message: 'La date du paiement est obligatoire.')]
    #[Assert\LessThanOrEqual(value: 'today', message: 'La date ne peut pas être dans le futur.')]
    private ?\DateTimeImmutable $datePaiement = null;

    #[ORM\Column(name: 'mode_paiement', length: 20)]
    #[Assert\Choice(choices: ['virement', 'cheque', 'especes', 'effet'], message: 'Mode de paiement invalide.')]
    private ?string $modePaiement = 'virement';

    #[ORM\Column(length: 20)]
    private string $statut = self::STATUT_VALIDE;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $referenceOperation = null;

    public function __construct()
    {
        $this->datePaiement = new \DateTimeImmutable('today');
    }

    public function getId(): ?int { return $this->id; }

    public function getFournisseur(): ?Fournisseur { return $this->fournisseur; }
    public function setFournisseur(Fournisseur $fournisseur): static { $this->fournisseur = $fournisseur; return $this; }

    public function getCommande(): ?Commande { return $this->commande; }
    public function setCommande(Commande $commande): static { $this->commande = $commande; return $this; }

    public function getMontant(): ?string { return $this->montant; }
    public function setMontant(?string $montant): static { $this->montant = $montant; return $this; }

    public function getDatePaiement(): ?\DateTimeImmutable { return $this->datePaiement; }
    public function setDatePaiement(?\DateTimeImmutable $date): static { $this->datePaiement = $date; return $this; }

    public function getModePaiement(): ?string { return $this->modePaiement; }
    public function setModePaiement(?string $mode): static { $this->modePaiement = $mode; return $this; }
    public function getModeLibelle(): string { return self::MODES[$this->modePaiement] ?? (string) $this->modePaiement; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): static { $this->statut = $statut; return $this; }
    public function getStatutLibelle(): string { return self::STATUTS[$this->statut] ?? $this->statut; }

    public function getReferenceOperation(): ?string { return $this->referenceOperation; }
    public function setReferenceOperation(?string $ref): static { $this->referenceOperation = $ref; return $this; }
}

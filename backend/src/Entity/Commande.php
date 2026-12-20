<?php

namespace App\Entity;

use App\Repository\CommandeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Commande passée par TechnoPlus auprès d'un fournisseur.
 *
 * Cycle de vie : en_attente → confirmee → en_preparation → expediee → livree (ou annulee).
 */
#[ORM\Entity(repositoryClass: CommandeRepository::class)]
#[ORM\Table(name: 'commande')]
class Commande
{
    public const STATUT_EN_ATTENTE = 'en_attente';
    public const STATUT_CONFIRMEE = 'confirmee';
    public const STATUT_EN_PREPARATION = 'en_preparation';
    public const STATUT_EXPEDIEE = 'expediee';
    public const STATUT_LIVREE = 'livree';
    public const STATUT_ANNULEE = 'annulee';

    public const STATUTS = [
        self::STATUT_EN_ATTENTE => 'En attente',
        self::STATUT_CONFIRMEE => 'Confirmée',
        self::STATUT_EN_PREPARATION => 'En préparation',
        self::STATUT_EXPEDIEE => 'Expédiée',
        self::STATUT_LIVREE => 'Livrée',
        self::STATUT_ANNULEE => 'Annulée',
    ];

    public const COULEURS = [
        self::STATUT_EN_ATTENTE => 'secondary',
        self::STATUT_CONFIRMEE => 'info',
        self::STATUT_EN_PREPARATION => 'primary',
        self::STATUT_EXPEDIEE => 'warning',
        self::STATUT_LIVREE => 'success',
        self::STATUT_ANNULEE => 'danger',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_commande')]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    private ?string $reference = null;

    #[ORM\ManyToOne(inversedBy: 'commandes')]
    #[ORM\JoinColumn(name: 'id_fournisseur', referencedColumnName: 'id_fournisseur', nullable: false, onDelete: 'RESTRICT')]
    #[Assert\NotNull(message: 'Le fournisseur est obligatoire.')]
    private ?Fournisseur $fournisseur = null;

    /** Utilisateur ayant passé la commande. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'id_utilisateur', referencedColumnName: 'id_utilisateur', nullable: false, onDelete: 'RESTRICT')]
    private ?Utilisateur $utilisateur = null;

    #[ORM\Column(name: 'date_commande', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateCommande;

    #[ORM\Column(name: 'montant_total', type: Types::DECIMAL, precision: 12, scale: 2)]
    private string $montantTotal = '0.00';

    #[ORM\Column(length: 20)]
    private string $statut = self::STATUT_EN_ATTENTE;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 1000)]
    private ?string $commentaire = null;

    /** @var Collection<int, LigneCommande> */
    #[ORM\OneToMany(targetEntity: LigneCommande::class, mappedBy: 'commande', cascade: ['persist'], orphanRemoval: true)]
    #[Assert\Count(min: 1, minMessage: 'La commande doit contenir au moins un produit.')]
    #[Assert\Valid]
    private Collection $lignes;

    #[ORM\OneToOne(targetEntity: Livraison::class, mappedBy: 'commande', cascade: ['persist'])]
    private ?Livraison $livraison = null;

    /** @var Collection<int, Facture> */
    #[ORM\OneToMany(targetEntity: Facture::class, mappedBy: 'commande')]
    private Collection $factures;

    /** @var Collection<int, Paiement> */
    #[ORM\OneToMany(targetEntity: Paiement::class, mappedBy: 'commande')]
    #[ORM\OrderBy(['datePaiement' => 'ASC'])]
    private Collection $paiements;

    public function __construct()
    {
        $this->dateCommande = new \DateTimeImmutable();
        $this->lignes = new ArrayCollection();
        $this->factures = new ArrayCollection();
        $this->paiements = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getReference(): ?string { return $this->reference; }
    public function setReference(string $reference): static { $this->reference = $reference; return $this; }

    public function getFournisseur(): ?Fournisseur { return $this->fournisseur; }
    public function setFournisseur(?Fournisseur $fournisseur): static { $this->fournisseur = $fournisseur; return $this; }

    public function getUtilisateur(): ?Utilisateur { return $this->utilisateur; }
    public function setUtilisateur(Utilisateur $utilisateur): static { $this->utilisateur = $utilisateur; return $this; }

    public function getDateCommande(): \DateTimeImmutable { return $this->dateCommande; }
    public function setDateCommande(\DateTimeImmutable $date): static { $this->dateCommande = $date; return $this; }

    public function getMontantTotal(): string { return $this->montantTotal; }

    public function recalculerMontant(): void
    {
        $total = 0.0;
        foreach ($this->lignes as $ligne) {
            $ligne->calculerSousTotal();
            $total += (float) $ligne->getSousTotal();
        }
        $this->montantTotal = number_format($total, 2, '.', '');
    }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): static { $this->statut = $statut; return $this; }
    public function getStatutLibelle(): string { return self::STATUTS[$this->statut] ?? $this->statut; }
    public function getStatutCouleur(): string { return self::COULEURS[$this->statut] ?? 'secondary'; }

    public function getCommentaire(): ?string { return $this->commentaire; }
    public function setCommentaire(?string $commentaire): static { $this->commentaire = $commentaire; return $this; }

    /** @return Collection<int, LigneCommande> */
    public function getLignes(): Collection { return $this->lignes; }

    public function addLigne(LigneCommande $ligne): static
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
            $ligne->setCommande($this);
        }

        return $this;
    }

    public function removeLigne(LigneCommande $ligne): static
    {
        $this->lignes->removeElement($ligne);

        return $this;
    }

    public function getNombreArticles(): int
    {
        $total = 0;
        foreach ($this->lignes as $ligne) {
            $total += (int) $ligne->getQuantite();
        }

        return $total;
    }

    public function getLivraison(): ?Livraison { return $this->livraison; }
    public function setLivraison(Livraison $livraison): static
    {
        $this->livraison = $livraison;
        $livraison->setCommande($this);

        return $this;
    }

    /** @return Collection<int, Facture> */
    public function getFactures(): Collection { return $this->factures; }
    public function getFacture(): ?Facture { return $this->factures->first() ?: null; }

    /** @return Collection<int, Paiement> */
    public function getPaiements(): Collection { return $this->paiements; }

    public function getMontantPaye(): float
    {
        $total = 0.0;
        foreach ($this->paiements as $paiement) {
            $total += (float) $paiement->getMontant();
        }

        return round($total, 2);
    }

    public function getResteAPayer(): float
    {
        $facture = $this->getFacture();
        $du = $facture ? (float) $facture->getMontantTtc() : 0.0;

        return max(0.0, round($du - $this->getMontantPaye(), 2));
    }

    public function isModifiableParFournisseur(): bool
    {
        return in_array($this->statut, [self::STATUT_EN_ATTENTE, self::STATUT_CONFIRMEE, self::STATUT_EN_PREPARATION], true);
    }

    public function isAnnulable(): bool
    {
        return in_array($this->statut, [self::STATUT_EN_ATTENTE, self::STATUT_CONFIRMEE, self::STATUT_EN_PREPARATION], true);
    }

    public function isReceptionnable(): bool
    {
        return $this->statut === self::STATUT_EXPEDIEE;
    }

    public function isCloturee(): bool
    {
        return in_array($this->statut, [self::STATUT_LIVREE, self::STATUT_ANNULEE], true);
    }

    public function isEnRetard(?\DateTimeImmutable $aujourdhui = null): bool
    {
        $datePrevue = $this->livraison?->getDatePrevue();

        return $datePrevue !== null
            && $datePrevue < ($aujourdhui ?? new \DateTimeImmutable('today'))
            && !$this->isCloturee();
    }
}

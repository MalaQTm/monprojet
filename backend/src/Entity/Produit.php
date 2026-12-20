<?php

namespace App\Entity;

use App\Repository\ProduitRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Produit commercialisé par TechnoPlus et son stock actuel.
 *
 * RG01 : référence unique. RG02 : une seule catégorie. RG04 : seuil >= 0. RG07 : stock jamais négatif.
 */
#[ORM\Entity(repositoryClass: ProduitRepository::class)]
#[ORM\Table(name: 'produit')]
#[ORM\Index(name: 'idx_produit_nom', columns: ['nom'])]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['reference'], message: 'Cette référence est déjà utilisée par un autre produit.')]
class Produit
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_produit')]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    #[Assert\NotBlank(message: 'La référence est obligatoire.')]
    #[Assert\Length(max: 50)]
    #[Assert\Regex(pattern: '/^[A-Z0-9][A-Z0-9\-_.]*$/', message: 'La référence ne doit contenir que des lettres majuscules, chiffres, tirets, points ou underscores.')]
    private ?string $reference = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Le nom du produit est obligatoire.')]
    #[Assert\Length(min: 2, max: 150)]
    private ?string $nom = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 2000)]
    private ?string $description = null;

    #[ORM\Column(name: 'prix_achat', type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank(message: "Le prix d'achat est obligatoire.")]
    #[Assert\PositiveOrZero(message: "Le prix d'achat doit être positif.")]
    private ?string $prixAchat = '0.00';

    #[ORM\Column(name: 'prix_vente', type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'Le prix de vente est obligatoire.')]
    #[Assert\PositiveOrZero(message: 'Le prix de vente doit être positif.')]
    private ?string $prixVente = '0.00';

    /** Quantité disponible en stock (mise à jour uniquement par les mouvements après création). */
    #[ORM\Column(options: ['unsigned' => true])]
    #[Assert\NotNull(message: 'La quantité est obligatoire.')]
    #[Assert\PositiveOrZero(message: 'La quantité ne peut pas être négative.')]
    private ?int $quantite = 0;

    #[ORM\Column(name: 'seuil_alerte', options: ['unsigned' => true])]
    #[Assert\NotNull(message: "Le seuil d'alerte est obligatoire.")]
    #[Assert\PositiveOrZero(message: "Le seuil d'alerte doit être supérieur ou égal à zéro.")]
    private ?int $seuilAlerte = 5;

    #[ORM\ManyToOne(inversedBy: 'produits')]
    #[ORM\JoinColumn(name: 'id_categorie', referencedColumnName: 'id_categorie', nullable: false, onDelete: 'RESTRICT')]
    #[Assert\NotNull(message: 'La catégorie est obligatoire.')]
    private ?Categorie $categorie = null;

    /** Fournisseur principal (facultatif). */
    #[ORM\ManyToOne(inversedBy: 'produits')]
    #[ORM\JoinColumn(name: 'id_fournisseur', referencedColumnName: 'id_fournisseur', nullable: true, onDelete: 'SET NULL')]
    private ?Fournisseur $fournisseur = null;

    /** true = actif ; false = désactivé (produit retiré mais conservé pour l'historique). */
    #[ORM\Column(name: 'statut')]
    private bool $actif = true;

    #[ORM\Column(name: 'date_creation', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateCreation;

    #[ORM\Column(name: 'date_modification', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateModification = null;

    public function __construct()
    {
        $this->dateCreation = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function majDateModification(): void
    {
        $this->dateModification = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getReference(): ?string { return $this->reference; }
    public function setReference(?string $reference): static { $this->reference = $reference !== null ? mb_strtoupper(trim($reference)) : null; return $this; }

    public function getNom(): ?string { return $this->nom; }
    public function setNom(?string $nom): static { $this->nom = $nom !== null ? trim($nom) : null; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function getPrixAchat(): ?string { return $this->prixAchat; }
    public function setPrixAchat(?string $prixAchat): static { $this->prixAchat = $prixAchat; return $this; }

    public function getPrixVente(): ?string { return $this->prixVente; }
    public function setPrixVente(?string $prixVente): static { $this->prixVente = $prixVente; return $this; }

    public function getQuantite(): ?int { return $this->quantite; }
    public function setQuantite(?int $quantite): static { $this->quantite = $quantite; return $this; }

    public function getSeuilAlerte(): ?int { return $this->seuilAlerte; }
    public function setSeuilAlerte(?int $seuilAlerte): static { $this->seuilAlerte = $seuilAlerte; return $this; }

    public function getCategorie(): ?Categorie { return $this->categorie; }
    public function setCategorie(?Categorie $categorie): static { $this->categorie = $categorie; return $this; }

    public function getFournisseur(): ?Fournisseur { return $this->fournisseur; }
    public function setFournisseur(?Fournisseur $fournisseur): static { $this->fournisseur = $fournisseur; return $this; }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): static { $this->actif = $actif; return $this; }

    public function getDateCreation(): \DateTimeImmutable { return $this->dateCreation; }
    public function getDateModification(): ?\DateTimeImmutable { return $this->dateModification; }

    /** RG09 : alerte lorsque le stock est inférieur ou égal au seuil. */
    public function isEnAlerte(): bool
    {
        return (int) $this->quantite <= (int) $this->seuilAlerte;
    }

    public function isEnRupture(): bool
    {
        return (int) $this->quantite === 0;
    }

    public function getValeurStock(): float
    {
        return (int) $this->quantite * (float) $this->prixAchat;
    }

    public function getMarge(): float
    {
        return (float) $this->prixVente - (float) $this->prixAchat;
    }

    /** Augmente le stock (RG05). */
    public function augmenterStock(int $quantite): void
    {
        if ($quantite <= 0) {
            throw new \InvalidArgumentException('La quantité doit être strictement positive.');
        }
        $this->quantite = (int) $this->quantite + $quantite;
    }

    /** Diminue le stock (RG06) sans jamais le rendre négatif (RG07, RG08). */
    public function diminuerStock(int $quantite): void
    {
        if ($quantite <= 0) {
            throw new \InvalidArgumentException('La quantité doit être strictement positive.');
        }
        if ($quantite > (int) $this->quantite) {
            throw new \DomainException('Stock insuffisant.');
        }
        $this->quantite = (int) $this->quantite - $quantite;
    }

    public function __toString(): string { return sprintf('%s — %s', $this->reference, $this->nom); }
}

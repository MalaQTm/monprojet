<?php

namespace App\Entity;

use App\Repository\MouvementRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Mouvement de stock (entrée ou sortie). RG10 : chaque mouvement validé est historisé.
 * RG11 : chaque mouvement est associé à l'utilisateur connecté.
 */
#[ORM\Entity(repositoryClass: MouvementRepository::class)]
#[ORM\Table(name: 'mouvement')]
#[ORM\Index(name: 'idx_mouvement_date', columns: ['date_mouvement'])]
#[ORM\Index(name: 'idx_mouvement_type', columns: ['type_mouvement'])]
class Mouvement
{
    public const TYPE_ENTREE = 'entree';
    public const TYPE_SORTIE = 'sortie';

    public const TYPES = [
        self::TYPE_ENTREE => 'Entrée',
        self::TYPE_SORTIE => 'Sortie',
    ];

    public const MOTIFS_ENTREE = [
        'Réception fournisseur' => 'Réception fournisseur',
        'Retour client' => 'Retour client',
        'Ajustement d\'inventaire' => 'Ajustement d\'inventaire',
    ];

    public const MOTIFS_SORTIE = [
        'Vente' => 'Vente',
        'Utilisation interne' => 'Utilisation interne',
        'Produit défectueux / casse' => 'Produit défectueux / casse',
        'Retour fournisseur' => 'Retour fournisseur',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_mouvement')]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'id_produit', referencedColumnName: 'id_produit', nullable: false, onDelete: 'RESTRICT')]
    private ?Produit $produit = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'id_utilisateur', referencedColumnName: 'id_utilisateur', nullable: false, onDelete: 'RESTRICT')]
    private ?Utilisateur $utilisateur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'id_fournisseur', referencedColumnName: 'id_fournisseur', nullable: true, onDelete: 'SET NULL')]
    private ?Fournisseur $fournisseur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'id_commande', referencedColumnName: 'id_commande', nullable: true, onDelete: 'SET NULL')]
    private ?Commande $commande = null;

    #[ORM\Column(name: 'type_mouvement', length: 10)]
    private ?string $type = null;

    #[ORM\Column(options: ['unsigned' => true])]
    private ?int $quantite = null;

    #[ORM\Column(name: 'stock_avant', options: ['unsigned' => true])]
    private int $stockAvant = 0;

    #[ORM\Column(name: 'stock_apres', options: ['unsigned' => true])]
    private int $stockApres = 0;

    #[ORM\Column(name: 'date_mouvement', type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $dateMouvement = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $motif = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $commentaire = null;

    #[ORM\Column(name: 'date_enregistrement', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateEnregistrement;

    public function __construct()
    {
        $this->dateEnregistrement = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getProduit(): ?Produit { return $this->produit; }
    public function setProduit(Produit $produit): static { $this->produit = $produit; return $this; }

    public function getUtilisateur(): ?Utilisateur { return $this->utilisateur; }
    public function setUtilisateur(Utilisateur $utilisateur): static { $this->utilisateur = $utilisateur; return $this; }

    public function getFournisseur(): ?Fournisseur { return $this->fournisseur; }
    public function setFournisseur(?Fournisseur $fournisseur): static { $this->fournisseur = $fournisseur; return $this; }

    public function getCommande(): ?Commande { return $this->commande; }
    public function setCommande(?Commande $commande): static { $this->commande = $commande; return $this; }

    public function getType(): ?string { return $this->type; }
    public function setType(string $type): static { $this->type = $type; return $this; }
    public function getTypeLibelle(): string { return self::TYPES[$this->type] ?? (string) $this->type; }
    public function isEntree(): bool { return $this->type === self::TYPE_ENTREE; }

    public function getQuantite(): ?int { return $this->quantite; }
    public function setQuantite(int $quantite): static { $this->quantite = $quantite; return $this; }

    public function getStockAvant(): int { return $this->stockAvant; }
    public function setStockAvant(int $stockAvant): static { $this->stockAvant = $stockAvant; return $this; }

    public function getStockApres(): int { return $this->stockApres; }
    public function setStockApres(int $stockApres): static { $this->stockApres = $stockApres; return $this; }

    public function getDateMouvement(): ?\DateTimeImmutable { return $this->dateMouvement; }
    public function setDateMouvement(\DateTimeImmutable $date): static { $this->dateMouvement = $date; return $this; }

    public function getMotif(): ?string { return $this->motif; }
    public function setMotif(?string $motif): static { $this->motif = $motif; return $this; }

    public function getCommentaire(): ?string { return $this->commentaire; }
    public function setCommentaire(?string $commentaire): static { $this->commentaire = $commentaire; return $this; }

    public function getDateEnregistrement(): \DateTimeImmutable { return $this->dateEnregistrement; }
}

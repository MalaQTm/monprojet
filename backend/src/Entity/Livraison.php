<?php

namespace App\Entity;

use App\Repository\LivraisonRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Suivi de la livraison d'une commande fournisseur.
 */
#[ORM\Entity(repositoryClass: LivraisonRepository::class)]
#[ORM\Table(name: 'livraison')]
class Livraison
{
    public const STATUT_EN_ATTENTE = 'en_attente';
    public const STATUT_EN_COURS = 'en_cours';
    public const STATUT_LIVREE = 'livree';
    public const STATUT_ANNULEE = 'annulee';

    public const STATUTS = [
        self::STATUT_EN_ATTENTE => 'En attente',
        self::STATUT_EN_COURS => 'En cours de livraison',
        self::STATUT_LIVREE => 'Livrée',
        self::STATUT_ANNULEE => 'Annulée',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_livraison')]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'livraison')]
    #[ORM\JoinColumn(name: 'id_commande', referencedColumnName: 'id_commande', nullable: false, unique: true, onDelete: 'CASCADE')]
    private ?Commande $commande = null;

    #[ORM\Column(name: 'date_prevue', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $datePrevue = null;

    #[ORM\Column(name: 'date_livraison', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateLivraison = null;

    #[ORM\Column(length: 20)]
    private string $statut = self::STATUT_EN_ATTENTE;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $commentaire = null;

    #[ORM\Column(name: 'date_relance_automatique_envoyee_le', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateRelanceAutomatiqueEnvoyeeLe = null;

    public function getId(): ?int { return $this->id; }

    public function getCommande(): ?Commande { return $this->commande; }
    public function setCommande(Commande $commande): static { $this->commande = $commande; return $this; }

    public function getDatePrevue(): ?\DateTimeImmutable { return $this->datePrevue; }
    public function setDatePrevue(?\DateTimeImmutable $date): static { $this->datePrevue = $date; return $this; }

    public function getDateLivraison(): ?\DateTimeImmutable { return $this->dateLivraison; }
    public function setDateLivraison(?\DateTimeImmutable $date): static { $this->dateLivraison = $date; return $this; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): static { $this->statut = $statut; return $this; }
    public function getStatutLibelle(): string { return self::STATUTS[$this->statut] ?? $this->statut; }

    public function getCommentaire(): ?string { return $this->commentaire; }
    public function setCommentaire(?string $commentaire): static { $this->commentaire = $commentaire; return $this; }

    public function getDateRelanceAutomatiqueEnvoyeeLe(): ?\DateTimeImmutable { return $this->dateRelanceAutomatiqueEnvoyeeLe; }
    public function setDateRelanceAutomatiqueEnvoyeeLe(?\DateTimeImmutable $date): static { $this->dateRelanceAutomatiqueEnvoyeeLe = $date; return $this; }
}

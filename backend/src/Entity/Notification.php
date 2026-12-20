<?php

namespace App\Entity;

use App\Repository\NotificationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Notification interne affichée dans l'application (pas d'envoi d'e-mail en V1).
 */
#[ORM\Entity(repositoryClass: NotificationRepository::class)]
#[ORM\Table(name: 'notification')]
#[ORM\Index(name: 'idx_notification_lecture', columns: ['id_utilisateur', 'statut_lecture'])]
class Notification
{
    public const TYPE_ALERTE = 'alerte';
    public const TYPE_COMMANDE = 'commande';
    public const TYPE_PAIEMENT = 'paiement';
    public const TYPE_INFO = 'info';

    public const ICONES = [
        self::TYPE_ALERTE => 'bi-exclamation-triangle-fill text-danger',
        self::TYPE_COMMANDE => 'bi-truck text-primary',
        self::TYPE_PAIEMENT => 'bi-cash-coin text-success',
        self::TYPE_INFO => 'bi-info-circle-fill text-info',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_notification')]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'id_utilisateur', referencedColumnName: 'id_utilisateur', nullable: false, onDelete: 'CASCADE')]
    private ?Utilisateur $utilisateur = null;

    #[ORM\Column(length: 150)]
    private ?string $titre = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $message = null;

    #[ORM\Column(length: 20)]
    private string $type = self::TYPE_INFO;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $lien = null;

    #[ORM\Column(name: 'date_creation', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateCreation;

    /** true = lue. */
    #[ORM\Column(name: 'statut_lecture')]
    private bool $lue = false;

    public function __construct()
    {
        $this->dateCreation = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getUtilisateur(): ?Utilisateur { return $this->utilisateur; }
    public function setUtilisateur(Utilisateur $utilisateur): static { $this->utilisateur = $utilisateur; return $this; }

    public function getTitre(): ?string { return $this->titre; }
    public function setTitre(string $titre): static { $this->titre = $titre; return $this; }

    public function getMessage(): ?string { return $this->message; }
    public function setMessage(string $message): static { $this->message = $message; return $this; }

    public function getType(): string { return $this->type; }
    public function setType(string $type): static { $this->type = $type; return $this; }
    public function getIcone(): string { return self::ICONES[$this->type] ?? self::ICONES[self::TYPE_INFO]; }

    public function getLien(): ?string { return $this->lien; }
    public function setLien(?string $lien): static { $this->lien = $lien; return $this; }

    public function getDateCreation(): \DateTimeImmutable { return $this->dateCreation; }

    public function isLue(): bool { return $this->lue; }
    public function setLue(bool $lue): static { $this->lue = $lue; return $this; }
}

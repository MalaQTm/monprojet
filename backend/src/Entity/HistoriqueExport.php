<?php

namespace App\Entity;

use App\Repository\HistoriqueExportRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Trace de chaque export de rapport (Excel).
 */
#[ORM\Entity(repositoryClass: HistoriqueExportRepository::class)]
#[ORM\Table(name: 'historique_export')]
class HistoriqueExport
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_export')]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'id_utilisateur', referencedColumnName: 'id_utilisateur', nullable: false, onDelete: 'CASCADE')]
    private ?Utilisateur $utilisateur = null;

    #[ORM\Column(name: 'nom_fichier', length: 255)]
    private ?string $nomFichier = null;

    #[ORM\Column(length: 10)]
    private string $format = 'xlsx';

    #[ORM\Column(name: 'type_rapport', length: 30)]
    private ?string $typeRapport = null;

    #[ORM\Column(name: 'date_debut', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateDebut = null;

    #[ORM\Column(name: 'date_fin', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateFin = null;

    #[ORM\Column(name: 'nombre_lignes')]
    private int $nombreLignes = 0;

    #[ORM\Column(name: 'date_export', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateExport;

    public function __construct()
    {
        $this->dateExport = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getUtilisateur(): ?Utilisateur { return $this->utilisateur; }
    public function setUtilisateur(Utilisateur $utilisateur): static { $this->utilisateur = $utilisateur; return $this; }

    public function getNomFichier(): ?string { return $this->nomFichier; }
    public function setNomFichier(string $nom): static { $this->nomFichier = $nom; return $this; }

    public function getFormat(): string { return $this->format; }
    public function setFormat(string $format): static { $this->format = $format; return $this; }

    public function getTypeRapport(): ?string { return $this->typeRapport; }
    public function setTypeRapport(string $type): static { $this->typeRapport = $type; return $this; }

    public function getDateDebut(): ?\DateTimeImmutable { return $this->dateDebut; }
    public function setDateDebut(?\DateTimeImmutable $date): static { $this->dateDebut = $date; return $this; }

    public function getDateFin(): ?\DateTimeImmutable { return $this->dateFin; }
    public function setDateFin(?\DateTimeImmutable $date): static { $this->dateFin = $date; return $this; }

    public function getNombreLignes(): int { return $this->nombreLignes; }
    public function setNombreLignes(int $n): static { $this->nombreLignes = $n; return $this; }

    public function getDateExport(): \DateTimeImmutable { return $this->dateExport; }
}

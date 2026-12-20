<?php

namespace App\Entity;

use App\Repository\UtilisateurRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Compte utilisateur de l'application (administrateur, gestionnaire de stock ou fournisseur).
 */
#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[ORM\Table(name: 'utilisateur')]
#[UniqueEntity(fields: ['email'], message: 'Cette adresse e-mail est déjà utilisée.')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const ROLE_ADMINISTRATEUR = 'administrateur';
    public const ROLE_GESTIONNAIRE = 'gestionnaire';
    public const ROLE_FOURNISSEUR = 'fournisseur';

    public const ROLES = [
        self::ROLE_ADMINISTRATEUR => 'Administrateur',
        self::ROLE_GESTIONNAIRE => 'Gestionnaire de stock',
        self::ROLE_FOURNISSEUR => 'Fournisseur',
    ];

    private const ROLES_SECURITE = [
        self::ROLE_ADMINISTRATEUR => 'ROLE_ADMIN',
        self::ROLE_GESTIONNAIRE => 'ROLE_GESTIONNAIRE',
        self::ROLE_FOURNISSEUR => 'ROLE_FOURNISSEUR',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_utilisateur')]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(min: 2, max: 100)]
    private ?string $nom = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: "L'adresse e-mail est obligatoire.")]
    #[Assert\Email(message: "L'adresse e-mail n'est pas valide.")]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    /** Mot de passe haché (jamais stocké en clair). */
    #[ORM\Column(name: 'mot_de_passe', length: 255)]
    private ?string $motDePasse = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: [self::ROLE_ADMINISTRATEUR, self::ROLE_GESTIONNAIRE, self::ROLE_FOURNISSEUR])]
    private string $role = self::ROLE_GESTIONNAIRE;

    /** true = compte actif ; false = compte désactivé. */
    #[ORM\Column(name: 'statut')]
    private bool $actif = true;

    /** Fournisseur rattaché (uniquement pour un compte de rôle « fournisseur »). */
    #[ORM\ManyToOne(inversedBy: 'comptes')]
    #[ORM\JoinColumn(name: 'id_fournisseur', referencedColumnName: 'id_fournisseur', nullable: true, onDelete: 'SET NULL')]
    private ?Fournisseur $fournisseur = null;

    #[ORM\Column(name: 'date_creation', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateCreation;

    #[ORM\Column(name: 'derniere_connexion', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $derniereConnexion = null;

    public function __construct()
    {
        $this->dateCreation = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getNom(): ?string { return $this->nom; }
    public function setNom(?string $nom): static { $this->nom = $nom !== null ? trim($nom) : null; return $this; }

    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $email): static { $this->email = $email !== null ? mb_strtolower(trim($email)) : null; return $this; }

    public function getUserIdentifier(): string { return (string) $this->email; }

    public function getRoles(): array
    {
        return array_values(array_unique([self::ROLES_SECURITE[$this->role] ?? 'ROLE_GESTIONNAIRE', 'ROLE_USER']));
    }

    public function getRole(): string { return $this->role; }
    public function setRole(string $role): static { $this->role = $role; return $this; }
    public function getRoleLibelle(): string { return self::ROLES[$this->role] ?? $this->role; }

    public function isAdministrateur(): bool { return $this->role === self::ROLE_ADMINISTRATEUR; }
    public function isFournisseur(): bool { return $this->role === self::ROLE_FOURNISSEUR; }

    public function getPassword(): ?string { return $this->motDePasse; }
    public function getMotDePasse(): ?string { return $this->motDePasse; }
    public function setMotDePasse(string $motDePasseHache): static { $this->motDePasse = $motDePasseHache; return $this; }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): static { $this->actif = $actif; return $this; }

    public function getFournisseur(): ?Fournisseur { return $this->fournisseur; }
    public function setFournisseur(?Fournisseur $fournisseur): static { $this->fournisseur = $fournisseur; return $this; }

    public function getDateCreation(): \DateTimeImmutable { return $this->dateCreation; }

    public function getDerniereConnexion(): ?\DateTimeImmutable { return $this->derniereConnexion; }
    public function setDerniereConnexion(?\DateTimeImmutable $date): static { $this->derniereConnexion = $date; return $this; }

    public function getInitiales(): string
    {
        $parties = preg_split('/\s+/', trim((string) $this->nom)) ?: [];
        $initiales = '';
        foreach (array_slice($parties, 0, 2) as $partie) {
            $initiales .= mb_strtoupper(mb_substr($partie, 0, 1));
        }

        return $initiales ?: '?';
    }

    #[Assert\Callback]
    public function validerFournisseur(\Symfony\Component\Validator\Context\ExecutionContextInterface $context): void
    {
        if ($this->role === self::ROLE_FOURNISSEUR && $this->fournisseur === null) {
            $context->buildViolation('Un compte fournisseur doit être rattaché à un fournisseur.')
                ->atPath('fournisseur')->addViolation();
        }
    }

    public function eraseCredentials(): void
    {
    }

    public function __serialize(): array
    {
        $donnees = (array) $this;
        // Le hash est réduit à une empreinte dans la session (bonne pratique Symfony 7.3+).
        $donnees["\0".self::class."\0motDePasse"] = hash('crc32c', (string) $this->motDePasse);

        return $donnees;
    }

    public function __toString(): string { return (string) $this->nom; }
}

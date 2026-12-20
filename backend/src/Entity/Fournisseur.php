<?php

namespace App\Entity;

use App\Repository\FournisseurRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Fournisseur de matériel informatique et ses coordonnées.
 */
#[ORM\Entity(repositoryClass: FournisseurRepository::class)]
#[ORM\Table(name: 'fournisseur')]
#[UniqueEntity(fields: ['nomEntreprise'], message: 'Un fournisseur porte déjà ce nom.')]
class Fournisseur
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_fournisseur')]
    private ?int $id = null;

    #[ORM\Column(name: 'nom_entreprise', length: 150, unique: true)]
    #[Assert\NotBlank(message: "Le nom de l'entreprise est obligatoire.")]
    #[Assert\Length(min: 2, max: 150)]
    private ?string $nomEntreprise = null;

    #[ORM\Column(name: 'nom_contact', length: 100)]
    #[Assert\NotBlank(message: 'Le nom du contact est obligatoire.')]
    #[Assert\Length(max: 100)]
    private ?string $nomContact = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: 'Le téléphone est obligatoire.')]
    #[Assert\Regex(pattern: '/^\+?[0-9 .\-]{8,20}$/', message: 'Le numéro de téléphone n\'est pas valide (ex. : 0522 12 34 56).')]
    private ?string $telephone = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: "L'adresse e-mail est obligatoire.")]
    #[Assert\Email(message: "L'adresse e-mail n'est pas valide.")]
    private ?string $email = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 500)]
    private ?string $adresse = null;

    #[ORM\Column(name: 'statut')]
    private bool $actif = true;

    #[ORM\Column(name: 'date_creation', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateCreation;

    /** @var Collection<int, Produit> */
    #[ORM\OneToMany(targetEntity: Produit::class, mappedBy: 'fournisseur')]
    private Collection $produits;

    /** @var Collection<int, Utilisateur> */
    #[ORM\OneToMany(targetEntity: Utilisateur::class, mappedBy: 'fournisseur')]
    private Collection $comptes;

    /** @var Collection<int, Commande> */
    #[ORM\OneToMany(targetEntity: Commande::class, mappedBy: 'fournisseur')]
    #[ORM\OrderBy(['dateCommande' => 'DESC'])]
    private Collection $commandes;

    public function __construct()
    {
        $this->dateCreation = new \DateTimeImmutable();
        $this->produits = new ArrayCollection();
        $this->comptes = new ArrayCollection();
        $this->commandes = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getNomEntreprise(): ?string { return $this->nomEntreprise; }
    public function setNomEntreprise(?string $nom): static { $this->nomEntreprise = $nom !== null ? trim($nom) : null; return $this; }

    public function getNomContact(): ?string { return $this->nomContact; }
    public function setNomContact(?string $nomContact): static { $this->nomContact = $nomContact; return $this; }

    public function getTelephone(): ?string { return $this->telephone; }
    public function setTelephone(?string $telephone): static { $this->telephone = $telephone; return $this; }

    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $email): static { $this->email = $email !== null ? mb_strtolower(trim($email)) : null; return $this; }

    public function getAdresse(): ?string { return $this->adresse; }
    public function setAdresse(?string $adresse): static { $this->adresse = $adresse; return $this; }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): static { $this->actif = $actif; return $this; }

    public function getDateCreation(): \DateTimeImmutable { return $this->dateCreation; }

    /** @return Collection<int, Produit> */
    public function getProduits(): Collection { return $this->produits; }

    /** @return Collection<int, Utilisateur> */
    public function getComptes(): Collection { return $this->comptes; }

    /** @return Collection<int, Commande> */
    public function getCommandes(): Collection { return $this->commandes; }

    public function __toString(): string { return (string) $this->nomEntreprise; }
}

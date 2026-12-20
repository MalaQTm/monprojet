<?php

namespace App\Dto;

use App\Entity\Fournisseur;
use App\Entity\Produit;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Données saisies dans les formulaires d'entrée et de sortie de stock.
 */
class MouvementStockDto
{
    #[Assert\NotNull(message: 'Choisissez un produit.')]
    public ?Produit $produit = null;

    /** RG12 : nombre entier strictement positif. */
    #[Assert\NotNull(message: 'La quantité est obligatoire.')]
    #[Assert\Positive(message: 'La quantité doit être un nombre entier strictement positif.')]
    #[Assert\LessThanOrEqual(value: 100000, message: 'La quantité saisie est trop élevée.')]
    public ?int $quantite = null;

    #[Assert\NotNull(message: 'La date est obligatoire.')]
    #[Assert\LessThanOrEqual(value: 'today', message: 'La date ne peut pas être dans le futur.')]
    public ?\DateTimeImmutable $date = null;

    public ?Fournisseur $fournisseur = null;

    #[Assert\NotBlank(message: 'Le motif est obligatoire.')]
    #[Assert\Length(max: 100)]
    public ?string $motif = null;

    #[Assert\Length(max: 500, maxMessage: 'Le commentaire ne doit pas dépasser {{ limit }} caractères.')]
    public ?string $commentaire = null;

    public function __construct()
    {
        $this->date = new \DateTimeImmutable('today');
    }
}

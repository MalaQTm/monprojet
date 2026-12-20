<?php

namespace App\Repository;

use App\Entity\Categorie;
use App\Entity\Produit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Produit>
 */
class ProduitRepository extends ServiceEntityRepository
{
    public const TRIS = [
        'nom' => 'p.nom',
        'reference' => 'p.reference',
        'quantite' => 'p.quantite',
        'prix' => 'p.prixVente',
        'categorie' => 'c.nom',
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Produit::class);
    }

    /**
     * Recherche multicritère pour la liste des produits.
     *
     * @param string|null $etat actif | inactif | alerte | rupture
     */
    public function rechercherQB(?string $recherche, ?Categorie $categorie, ?string $etat, string $tri = 'nom', string $ordre = 'ASC'): QueryBuilder
    {
        $qb = $this->createQueryBuilder('p')
            ->innerJoin('p.categorie', 'c')->addSelect('c')
            ->leftJoin('p.fournisseur', 'f')->addSelect('f');

        if ($recherche) {
            $qb->andWhere('p.nom LIKE :q OR p.reference LIKE :q OR p.description LIKE :q')
                ->setParameter('q', '%'.$recherche.'%');
        }
        if ($categorie) {
            $qb->andWhere('p.categorie = :cat')->setParameter('cat', $categorie);
        }

        switch ($etat) {
            case 'inactif':
                $qb->andWhere('p.actif = false');
                break;
            case 'alerte':
                $qb->andWhere('p.actif = true')->andWhere('p.quantite <= p.seuilAlerte');
                break;
            case 'rupture':
                $qb->andWhere('p.actif = true')->andWhere('p.quantite = 0');
                break;
            case 'tous':
                break;
            default:
                $qb->andWhere('p.actif = true');
        }

        $colonne = self::TRIS[$tri] ?? self::TRIS['nom'];
        $qb->orderBy($colonne, strtoupper($ordre) === 'DESC' ? 'DESC' : 'ASC')->addOrderBy('p.id', 'ASC');

        return $qb;
    }

    public function actifsQB(): QueryBuilder
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.categorie', 'c')->addSelect('c')
            ->andWhere('p.actif = true')
            ->orderBy('p.nom', 'ASC');
    }

    /**
     * RG09 : produits actifs dont la quantité est inférieure ou égale au seuil d'alerte.
     *
     * @return Produit[]
     */
    public function findEnAlerte(?int $limite = null): array
    {
        $qb = $this->createQueryBuilder('p')
            ->innerJoin('p.categorie', 'c')->addSelect('c')
            ->leftJoin('p.fournisseur', 'f')->addSelect('f')
            ->andWhere('p.actif = true')
            ->andWhere('p.quantite <= p.seuilAlerte')
            ->orderBy('p.quantite', 'ASC')
            ->addOrderBy('p.nom', 'ASC');
        if ($limite) {
            $qb->setMaxResults($limite);
        }

        return $qb->getQuery()->getResult();
    }

    public function countEnAlerte(): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.actif = true')
            ->andWhere('p.quantite <= p.seuilAlerte')
            ->getQuery()->getSingleScalarResult();
    }

    public function countEnRupture(): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.actif = true')->andWhere('p.quantite = 0')
            ->getQuery()->getSingleScalarResult();
    }

    public function countActifs(): int
    {
        return (int) $this->count(['actif' => true]);
    }

    public function valeurTotaleStock(): float
    {
        return (float) $this->createQueryBuilder('p')
            ->select('COALESCE(SUM(p.quantite * p.prixAchat), 0)')
            ->andWhere('p.actif = true')
            ->getQuery()->getSingleScalarResult();
    }

    public function quantiteTotale(): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COALESCE(SUM(p.quantite), 0)')
            ->andWhere('p.actif = true')
            ->getQuery()->getSingleScalarResult();
    }

    /** @return array<int, array{categorie: string, quantite: int}> */
    public function stockParCategorie(): array
    {
        return $this->createQueryBuilder('p')
            ->select('c.nom AS categorie', 'COALESCE(SUM(p.quantite), 0) AS quantite')
            ->innerJoin('p.categorie', 'c')
            ->andWhere('p.actif = true')
            ->groupBy('c.id')
            ->orderBy('quantite', 'DESC')
            ->getQuery()->getArrayResult();
    }

    /** Recharge le produit avec un verrou exclusif (SELECT ... FOR UPDATE) dans une transaction. */
    public function verrouiller(Produit $produit): Produit
    {
        $this->getEntityManager()->refresh($produit, LockMode::PESSIMISTIC_WRITE);

        return $produit;
    }

    /** @return Produit[] */
    public function findPourRapport(): array
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.categorie', 'c')->addSelect('c')
            ->leftJoin('p.fournisseur', 'f')->addSelect('f')
            ->orderBy('c.nom', 'ASC')->addOrderBy('p.nom', 'ASC')
            ->getQuery()->getResult();
    }
}

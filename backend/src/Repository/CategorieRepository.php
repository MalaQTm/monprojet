<?php

namespace App\Repository;

use App\Entity\Categorie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Categorie>
 */
class CategorieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Categorie::class);
    }

    /**
     * Liste des catégories avec le nombre de produits et la quantité totale en stock.
     *
     * @return array<int, array{categorie: Categorie, nbProduits: int, quantiteTotale: int}>
     */
    public function findAvecStatistiques(?string $recherche = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->select('c AS categorie', 'COUNT(p.id) AS nbProduits', 'COALESCE(SUM(p.quantite), 0) AS quantiteTotale')
            ->leftJoin('c.produits', 'p')
            ->groupBy('c.id')
            ->orderBy('c.nom', 'ASC');

        if ($recherche) {
            $qb->andWhere('c.nom LIKE :q OR c.description LIKE :q')->setParameter('q', '%'.$recherche.'%');
        }

        return array_map(static fn (array $ligne) => [
            'categorie' => $ligne['categorie'],
            'nbProduits' => (int) $ligne['nbProduits'],
            'quantiteTotale' => (int) $ligne['quantiteTotale'],
        ], $qb->getQuery()->getResult());
    }

    public function countProduits(Categorie $categorie): int
    {
        return (int) $this->getEntityManager()->createQuery(
            'SELECT COUNT(p.id) FROM App\Entity\Produit p WHERE p.categorie = :c'
        )->setParameter('c', $categorie)->getSingleScalarResult();
    }
}

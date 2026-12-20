<?php

namespace App\Repository;

use App\Entity\Fournisseur;
use App\Entity\Paiement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Paiement>
 */
class PaiementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Paiement::class);
    }

    /** @return Paiement[] */
    public function findPourFournisseur(?Fournisseur $fournisseur = null): array
    {
        $qb = $this->createQueryBuilder('pa')
            ->innerJoin('pa.commande', 'c')->addSelect('c')
            ->innerJoin('pa.fournisseur', 'f')->addSelect('f')
            ->orderBy('pa.datePaiement', 'DESC')->addOrderBy('pa.id', 'DESC');
        if ($fournisseur) {
            $qb->andWhere('pa.fournisseur = :f')->setParameter('f', $fournisseur);
        }

        return $qb->getQuery()->getResult();
    }

    public function totalPour(Fournisseur $fournisseur): float
    {
        return (float) $this->createQueryBuilder('pa')
            ->select('COALESCE(SUM(pa.montant), 0)')
            ->andWhere('pa.fournisseur = :f')->setParameter('f', $fournisseur)
            ->getQuery()->getSingleScalarResult();
    }
}

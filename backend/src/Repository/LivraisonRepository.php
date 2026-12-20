<?php

namespace App\Repository;

use App\Entity\Livraison;
use App\Entity\Commande;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Livraison>
 */
class LivraisonRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Livraison::class);
    }

    /** @return Livraison[] */
    public function findEnRetardPourRelanceAutomatique(): array
    {
        return $this->createQueryBuilder('l')
            ->innerJoin('l.commande', 'c')->addSelect('c')
            ->innerJoin('c.fournisseur', 'f')->addSelect('f')
            ->andWhere('l.datePrevue < :aujourdhui')
            ->andWhere('l.dateRelanceAutomatiqueEnvoyeeLe IS NULL')
            ->andWhere('l.statut NOT IN (:livraisonsCloturees)')
            ->andWhere('c.statut NOT IN (:commandesCloturees)')
            ->setParameter('aujourdhui', new \DateTimeImmutable('today'))
            ->setParameter('livraisonsCloturees', [Livraison::STATUT_LIVREE, Livraison::STATUT_ANNULEE])
            ->setParameter('commandesCloturees', [Commande::STATUT_LIVREE, Commande::STATUT_ANNULEE])
            ->getQuery()
            ->getResult();
    }
}

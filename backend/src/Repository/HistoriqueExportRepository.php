<?php

namespace App\Repository;

use App\Entity\HistoriqueExport;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<HistoriqueExport>
 */
class HistoriqueExportRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HistoriqueExport::class);
    }

    /** @return HistoriqueExport[] */
    public function findDerniers(int $nombre = 10): array
    {
        return $this->createQueryBuilder('h')
            ->innerJoin('h.utilisateur', 'u')->addSelect('u')
            ->orderBy('h.dateExport', 'DESC')
            ->setMaxResults($nombre)
            ->getQuery()->getResult();
    }
}

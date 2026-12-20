<?php

namespace App\Repository;

use App\Entity\Notification;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Notification>
 */
class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    public function countNonLues(Utilisateur $utilisateur): int
    {
        return (int) $this->count(['utilisateur' => $utilisateur, 'lue' => false]);
    }

    /** @return Notification[] */
    public function findDernieres(Utilisateur $utilisateur, int $nombre = 6): array
    {
        return $this->findBy(['utilisateur' => $utilisateur], ['dateCreation' => 'DESC', 'id' => 'DESC'], $nombre);
    }

    public function marquerToutesLues(Utilisateur $utilisateur): int
    {
        return $this->createQueryBuilder('n')
            ->update()
            ->set('n.lue', 'true')
            ->andWhere('n.utilisateur = :u')->setParameter('u', $utilisateur)
            ->andWhere('n.lue = false')
            ->getQuery()->execute();
    }
}

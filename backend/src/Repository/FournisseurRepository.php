<?php

namespace App\Repository;

use App\Entity\Fournisseur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Fournisseur>
 */
class FournisseurRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Fournisseur::class);
    }

    public function rechercherQB(?string $recherche, ?string $statut): QueryBuilder
    {
        $qb = $this->createQueryBuilder('f')->orderBy('f.nomEntreprise', 'ASC');
        if ($recherche) {
            $qb->andWhere('f.nomEntreprise LIKE :q OR f.nomContact LIKE :q OR f.email LIKE :q OR f.telephone LIKE :q')
                ->setParameter('q', '%'.$recherche.'%');
        }
        if ($statut === 'actif' || $statut === 'inactif') {
            $qb->andWhere('f.actif = :a')->setParameter('a', $statut === 'actif');
        }

        return $qb;
    }

    public function actifsQB(): QueryBuilder
    {
        return $this->createQueryBuilder('f')->andWhere('f.actif = true')->orderBy('f.nomEntreprise', 'ASC');
    }

    /** Indique si le fournisseur est utilisé dans une opération (produit, mouvement, commande, compte). */
    public function estUtilise(Fournisseur $fournisseur): bool
    {
        $em = $this->getEntityManager();
        foreach ([
            'SELECT COUNT(p.id) FROM App\Entity\Produit p WHERE p.fournisseur = :f',
            'SELECT COUNT(m.id) FROM App\Entity\Mouvement m WHERE m.fournisseur = :f',
            'SELECT COUNT(c.id) FROM App\Entity\Commande c WHERE c.fournisseur = :f',
            'SELECT COUNT(u.id) FROM App\Entity\Utilisateur u WHERE u.fournisseur = :f',
        ] as $dql) {
            if ((int) $em->createQuery($dql)->setParameter('f', $fournisseur)->getSingleScalarResult() > 0) {
                return true;
            }
        }

        return false;
    }
}

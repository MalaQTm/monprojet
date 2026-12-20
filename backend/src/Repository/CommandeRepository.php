<?php

namespace App\Repository;

use App\Entity\Commande;
use App\Entity\Fournisseur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Commande>
 */
class CommandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commande::class);
    }

    public function filtrerQB(?string $statut = null, ?Fournisseur $fournisseur = null, ?string $recherche = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('c')
            ->innerJoin('c.fournisseur', 'f')->addSelect('f')
            ->innerJoin('c.utilisateur', 'u')->addSelect('u')
            ->leftJoin('c.livraison', 'l')->addSelect('l')
            ->orderBy('c.dateCommande', 'DESC')->addOrderBy('c.id', 'DESC');

        if ($statut && isset(Commande::STATUTS[$statut])) {
            $qb->andWhere('c.statut = :s')->setParameter('s', $statut);
        }
        if ($fournisseur) {
            $qb->andWhere('c.fournisseur = :f')->setParameter('f', $fournisseur);
        }
        if ($recherche) {
            $qb->andWhere('c.reference LIKE :q')->setParameter('q', '%'.$recherche.'%');
        }

        return $qb;
    }

    /** @return array<string, int> */
    public function compterParStatut(?Fournisseur $fournisseur = null): array
    {
        $qb = $this->createQueryBuilder('c')->select('c.statut AS statut', 'COUNT(c.id) AS total')->groupBy('c.statut');
        if ($fournisseur) {
            $qb->andWhere('c.fournisseur = :f')->setParameter('f', $fournisseur);
        }
        $resultat = array_fill_keys(array_keys(Commande::STATUTS), 0);
        foreach ($qb->getQuery()->getArrayResult() as $ligne) {
            $resultat[$ligne['statut']] = (int) $ligne['total'];
        }

        return $resultat;
    }

    public function prochaineReference(): string
    {
        $annee = (new \DateTimeImmutable())->format('Y');
        $derniere = $this->createQueryBuilder('c')
            ->select('c.reference')
            ->andWhere('c.reference LIKE :p')->setParameter('p', "CMD-$annee-%")
            ->orderBy('c.reference', 'DESC')->setMaxResults(1)
            ->getQuery()->getOneOrNullResult();
        $numero = $derniere ? ((int) substr($derniere['reference'], -4)) + 1 : 1;

        return sprintf('CMD-%s-%04d', $annee, $numero);
    }
}

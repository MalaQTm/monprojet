<?php

namespace App\Repository;

use App\Entity\Facture;
use App\Entity\Fournisseur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Facture>
 */
class FactureRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Facture::class);
    }

    /** @return Facture[] */
    public function findPourFournisseur(?Fournisseur $fournisseur = null): array
    {
        $qb = $this->createQueryBuilder('fa')
            ->innerJoin('fa.commande', 'c')->addSelect('c')
            ->innerJoin('c.fournisseur', 'f')->addSelect('f')
            ->orderBy('fa.dateFacture', 'DESC')->addOrderBy('fa.id', 'DESC');
        if ($fournisseur) {
            $qb->andWhere('c.fournisseur = :f')->setParameter('f', $fournisseur);
        }

        return $qb->getQuery()->getResult();
    }

    public function prochainNumero(): string
    {
        $annee = (new \DateTimeImmutable())->format('Y');
        $derniere = $this->createQueryBuilder('fa')
            ->select('fa.numeroFacture')
            ->andWhere('fa.numeroFacture LIKE :p')->setParameter('p', "FAC-$annee-%")
            ->orderBy('fa.numeroFacture', 'DESC')->setMaxResults(1)
            ->getQuery()->getOneOrNullResult();
        $numero = $derniere ? ((int) substr($derniere['numeroFacture'], -4)) + 1 : 1;

        return sprintf('FAC-%s-%04d', $annee, $numero);
    }

    public function totalImpaye(?Fournisseur $fournisseur = null): float
    {
        $total = 0.0;
        foreach ($this->findPourFournisseur($fournisseur) as $facture) {
            $total += $facture->getCommande()->getResteAPayer();
        }

        return $total;
    }
}

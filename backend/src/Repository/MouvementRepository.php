<?php

namespace App\Repository;

use App\Entity\Mouvement;
use App\Entity\Produit;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Mouvement>
 */
class MouvementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Mouvement::class);
    }

    /** Filtrage de l'historique par produit, type, utilisateur et période (4.8). */
    public function filtrerQB(
        ?Produit $produit = null,
        ?string $type = null,
        ?\DateTimeInterface $debut = null,
        ?\DateTimeInterface $fin = null,
        ?Utilisateur $utilisateur = null,
    ): QueryBuilder {
        $qb = $this->createQueryBuilder('m')
            ->innerJoin('m.produit', 'p')->addSelect('p')
            ->innerJoin('m.utilisateur', 'u')->addSelect('u')
            ->leftJoin('m.fournisseur', 'f')->addSelect('f')
            ->orderBy('m.dateMouvement', 'DESC')
            ->addOrderBy('m.id', 'DESC');

        if ($produit) {
            $qb->andWhere('m.produit = :produit')->setParameter('produit', $produit);
        }
        if ($type && isset(Mouvement::TYPES[$type])) {
            $qb->andWhere('m.type = :type')->setParameter('type', $type);
        }
        if ($debut) {
            $qb->andWhere('m.dateMouvement >= :debut')
                ->setParameter('debut', \DateTimeImmutable::createFromInterface($debut)->setTime(0, 0));
        }
        if ($fin) {
            $qb->andWhere('m.dateMouvement <= :fin')
                ->setParameter('fin', \DateTimeImmutable::createFromInterface($fin)->setTime(23, 59, 59));
        }
        if ($utilisateur) {
            $qb->andWhere('m.utilisateur = :u')->setParameter('u', $utilisateur);
        }

        return $qb;
    }

    /** @return Mouvement[] */
    public function findDerniers(int $nombre = 8): array
    {
        return $this->filtrerQB()->setMaxResults($nombre)->getQuery()->getResult();
    }

    public function countPourProduit(Produit $produit): int
    {
        return (int) $this->count(['produit' => $produit]);
    }

    /** @return array{entrees: int, sorties: int} */
    public function totauxPeriode(\DateTimeInterface $debut, \DateTimeInterface $fin): array
    {
        $lignes = $this->createQueryBuilder('m')
            ->select('m.type AS type', 'COALESCE(SUM(m.quantite), 0) AS total')
            ->andWhere('m.dateMouvement BETWEEN :d AND :f')
            ->setParameter('d', $debut)->setParameter('f', $fin)
            ->groupBy('m.type')
            ->getQuery()->getArrayResult();

        $totaux = ['entrees' => 0, 'sorties' => 0];
        foreach ($lignes as $ligne) {
            $totaux[$ligne['type'] === Mouvement::TYPE_ENTREE ? 'entrees' : 'sorties'] = (int) $ligne['total'];
        }

        return $totaux;
    }

    /**
     * Quantités entrées / sorties par jour pour le graphique du tableau de bord.
     *
     * @return array{labels: string[], entrees: int[], sorties: int[]}
     */
    public function statistiquesQuotidiennes(int $jours = 14): array
    {
        $debut = (new \DateTimeImmutable('today'))->modify(sprintf('-%d days', $jours - 1));
        $mouvements = $this->createQueryBuilder('m')
            ->select('m.type AS type', 'm.quantite AS quantite', 'm.dateMouvement AS date')
            ->andWhere('m.dateMouvement >= :debut')->setParameter('debut', $debut)
            ->getQuery()->getArrayResult();

        $serie = [];
        for ($i = 0; $i < $jours; ++$i) {
            $serie[$debut->modify("+$i days")->format('Y-m-d')] = ['entree' => 0, 'sortie' => 0];
        }
        foreach ($mouvements as $m) {
            $cle = $m['date']->format('Y-m-d');
            if (isset($serie[$cle])) {
                $serie[$cle][$m['type']] += (int) $m['quantite'];
            }
        }

        return [
            'labels' => array_map(static fn (string $d) => (new \DateTimeImmutable($d))->format('d/m'), array_keys($serie)),
            'entrees' => array_column($serie, 'entree'),
            'sorties' => array_column($serie, 'sortie'),
        ];
    }

    public function countAujourdhui(): int
    {
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->andWhere('m.dateMouvement >= :d')->setParameter('d', new \DateTimeImmutable('today'))
            ->getQuery()->getSingleScalarResult();
    }
}

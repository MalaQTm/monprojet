<?php

namespace App\Repository;

use App\Entity\Fournisseur;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<Utilisateur>
 */
class UtilisateurRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Utilisateur::class);
    }

    /** Re-hache automatiquement un mot de passe si l'algorithme évolue. */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof Utilisateur) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }
        $user->setMotDePasse($newHashedPassword);
        $this->getEntityManager()->flush();
    }

    public function rechercherQB(?string $recherche, ?string $role, ?string $statut): QueryBuilder
    {
        $qb = $this->createQueryBuilder('u')
            ->leftJoin('u.fournisseur', 'f')->addSelect('f')
            ->orderBy('u.nom', 'ASC');

        if ($recherche) {
            $qb->andWhere('u.nom LIKE :q OR u.email LIKE :q')->setParameter('q', '%'.$recherche.'%');
        }
        if ($role && isset(Utilisateur::ROLES[$role])) {
            $qb->andWhere('u.role = :role')->setParameter('role', $role);
        }
        if ($statut === 'actif' || $statut === 'inactif') {
            $qb->andWhere('u.actif = :actif')->setParameter('actif', $statut === 'actif');
        }

        return $qb;
    }

    /**
     * @param string[] $roles
     * @return Utilisateur[]
     */
    public function findActifsParRoles(array $roles): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.role IN (:roles)')->setParameter('roles', $roles)
            ->andWhere('u.actif = true')
            ->getQuery()->getResult();
    }

    /** @return Utilisateur[] */
    public function findComptesActifsDuFournisseur(Fournisseur $fournisseur): array
    {
        return $this->findBy(['fournisseur' => $fournisseur, 'actif' => true, 'role' => Utilisateur::ROLE_FOURNISSEUR]);
    }

    /** Un compte ayant enregistré des mouvements ou des commandes ne peut pas être supprimé. */
    public function aDeLActivite(Utilisateur $utilisateur): bool
    {
        $em = $this->getEntityManager();
        foreach ([
            'SELECT COUNT(m.id) FROM App\Entity\Mouvement m WHERE m.utilisateur = :u',
            'SELECT COUNT(c.id) FROM App\Entity\Commande c WHERE c.utilisateur = :u',
        ] as $dql) {
            if ((int) $em->createQuery($dql)->setParameter('u', $utilisateur)->getSingleScalarResult() > 0) {
                return true;
            }
        }

        return false;
    }

    public function countAdministrateursActifs(): int
    {
        return (int) $this->count(['role' => Utilisateur::ROLE_ADMINISTRATEUR, 'actif' => true]);
    }
}

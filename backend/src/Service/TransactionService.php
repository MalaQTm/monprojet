<?php

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;

/**
 * Exécute un traitement dans une transaction MySQL : COMMIT si tout réussit, ROLLBACK sinon.
 *
 * Contrairement à EntityManager::wrapInTransaction(), l'EntityManager reste ouvert après un
 * refus métier, ce qui permet de réafficher le formulaire avec le message d'erreur.
 * Les transactions imbriquées utilisent des points de sauvegarde (SAVEPOINT).
 */
class TransactionService
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /**
     * @template T
     * @param callable(): T $traitement
     * @return T
     */
    public function executer(callable $traitement): mixed
    {
        $connexion = $this->em->getConnection();
        $connexion->beginTransaction();
        try {
            $resultat = $traitement();
            $this->em->flush();
            $connexion->commit();

            return $resultat;
        } catch (\Throwable $e) {
            if ($connexion->isTransactionActive()) {
                $connexion->rollBack();
            }
            throw $e;
        }
    }
}

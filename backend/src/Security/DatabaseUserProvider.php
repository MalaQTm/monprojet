<?php

namespace App\Security;

use Doctrine\DBAL\Connection;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

final class DatabaseUserProvider implements UserProviderInterface
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $row = $this->connection->fetchAssociative(
            'SELECT id_utilisateur, email, mot_de_passe, role, statut, must_change_password, prenom, nom
             FROM utilisateur WHERE email = ? LIMIT 1',
            [trim($identifier)]
        );

        if ($row === false) {
            $exception = new UserNotFoundException('Utilisateur introuvable.');
            $exception->setUserIdentifier($identifier);

            throw $exception;
        }

        return $this->fromRow($row);
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof AuthenticatedUser) {
            throw new \InvalidArgumentException('Type utilisateur non pris en charge.');
        }

        $row = $this->connection->fetchAssociative(
            'SELECT id_utilisateur, email, mot_de_passe, role, statut, must_change_password, prenom, nom
             FROM utilisateur WHERE id_utilisateur = ? LIMIT 1',
            [$user->getId()]
        );

        if ($row === false) {
            $exception = new UserNotFoundException('Utilisateur introuvable.');
            $exception->setUserIdentifier($user->getUserIdentifier());

            throw $exception;
        }

        return $this->fromRow($row);
    }

    public function supportsClass(string $class): bool
    {
        return is_a($class, AuthenticatedUser::class, true);
    }

    private function fromRow(array $row): AuthenticatedUser
    {
        return new AuthenticatedUser(
            (int) $row['id_utilisateur'],
            (string) $row['email'],
            (string) $row['mot_de_passe'],
            (string) $row['role'],
            (bool) $row['statut'],
            (bool) $row['must_change_password'],
            (string) $row['prenom'],
            (string) $row['nom'],
        );
    }
}

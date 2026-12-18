<?php

namespace App\Security;

use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class AuthenticatedUser implements UserInterface, PasswordAuthenticatedUserInterface
{
    public function __construct(
        private readonly int $id,
        private readonly string $email,
        private readonly string $passwordHash,
        private readonly string $businessRole,
        private readonly bool $active,
        private readonly bool $mustChangePassword,
        private readonly string $firstName,
        private readonly string $lastName,
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getPassword(): string
    {
        return $this->passwordHash;
    }

    public function getRoles(): array
    {
        $role = match ($this->businessRole) {
            'administrateur' => 'ROLE_ADMIN',
            'gestionnaire' => 'ROLE_GESTIONNAIRE',
            'fournisseur' => 'ROLE_FOURNISSEUR',
            default => 'ROLE_USER',
        };

        return array_values(array_unique(['ROLE_USER', $role]));
    }

    public function getBusinessRole(): string
    {
        return $this->businessRole;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function mustChangePassword(): bool
    {
        return $this->mustChangePassword;
    }

    public function getDisplayName(): string
    {
        return trim($this->firstName.' '.$this->lastName);
    }

    public function eraseCredentials(): void
    {
    }
}

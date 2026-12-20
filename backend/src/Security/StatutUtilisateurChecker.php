<?php

namespace App\Security;

use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Refuse la connexion (et déconnecte) un compte désactivé par l'administrateur.
 */
class StatutUtilisateurChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if ($user instanceof Utilisateur && !$user->isActif()) {
            throw new CustomUserMessageAccountStatusException('Votre compte est désactivé. Contactez l\'administrateur.');
        }
        if ($user instanceof Utilisateur && $user->isFournisseur() && ($user->getFournisseur() === null || !$user->getFournisseur()->isActif())) {
            throw new CustomUserMessageAccountStatusException('Le fournisseur associé à ce compte est désactivé.');
        }
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
    }
}

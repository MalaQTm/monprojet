<?php

namespace App\Security;

use App\Entity\Utilisateur;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Contrôles à la connexion :
 *  - avant le mot de passe : compte désactivé, fournisseur désactivé ;
 *  - après le mot de passe : le compte doit correspondre à l'espace de connexion choisi
 *    (champ « espace » envoyé par le frontend : gestionnaire, fournisseur ou administrateur).
 *    Ce contrôle a lieu après la vérification du mot de passe pour ne pas révéler
 *    à un inconnu si une adresse e-mail existe.
 */
class StatutUtilisateurChecker implements UserCheckerInterface
{
    /** Espace de connexion => rôle accepté, et message si le rôle ne correspond pas. */
    private const ESPACES = [
        'gestionnaire' => Utilisateur::ROLE_GESTIONNAIRE,
        'fournisseur' => Utilisateur::ROLE_FOURNISSEUR,
        'administrateur' => Utilisateur::ROLE_ADMINISTRATEUR,
    ];

    private const ORIENTATIONS = [
        Utilisateur::ROLE_ADMINISTRATEUR => 'Les administrateurs se connectent depuis l\'espace administrateur.',
        Utilisateur::ROLE_GESTIONNAIRE => 'Ce compte est un compte gestionnaire : utilisez l\'espace gestionnaire.',
        Utilisateur::ROLE_FOURNISSEUR => 'Ce compte est un compte fournisseur : utilisez l\'espace fournisseur.',
    ];

    public function __construct(private readonly RequestStack $requetes)
    {
    }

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
        if (!$user instanceof Utilisateur) {
            return;
        }
        $espace = $this->espaceDemande();
        if ($espace === null) {
            return;
        }
        if (!isset(self::ESPACES[$espace])) {
            throw new CustomUserMessageAccountStatusException('Espace de connexion inconnu.');
        }
        if ($user->getRole() !== self::ESPACES[$espace]) {
            throw new CustomUserMessageAccountStatusException(self::ORIENTATIONS[$user->getRole()] ?? 'Ce compte n\'a pas accès à cet espace.');
        }
    }

    /** Espace choisi sur la page de connexion, ou null s'il n'est pas précisé. */
    private function espaceDemande(): ?string
    {
        $requete = $this->requetes->getCurrentRequest();
        if ($requete === null || $requete->attributes->get('_route') !== 'api_connexion') {
            return null;
        }
        try {
            $donnees = $requete->toArray();
        } catch (\Throwable) {
            return null;
        }
        $espace = $donnees['espace'] ?? null;

        return is_string($espace) && $espace !== '' ? $espace : null;
    }
}

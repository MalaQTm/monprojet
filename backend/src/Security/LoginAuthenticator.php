<?php

namespace App\Security;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\CustomCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;

final class LoginAuthenticator extends AbstractLoginFormAuthenticator
{
    private const ROLE_TITLES = [
        'administrateur' => 'administrateur',
        'gestionnaire' => 'gestionnaire',
        'fournisseur' => 'fournisseur',
    ];

    public function __construct(
        private readonly DatabaseUserProvider $userProvider,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly Connection $connection,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function supports(Request $request): bool
    {
        return $request->attributes->get('_route') === 'app_login' && $request->isMethod('POST');
    }

    public function authenticate(Request $request): Passport
    {
        $email = trim((string) $request->request->get('email', ''));
        $password = (string) $request->request->get('password', '');
        $selectedRole = (string) $request->request->get('role', '');
        $request->getSession()->set('_security.last_username', $email);

        if ($email === '' || !isset(self::ROLE_TITLES[$selectedRole])) {
            throw new CustomUserMessageAuthenticationException('Renseignez un e-mail et sélectionnez un rôle valide.');
        }

        $rememberMe = new RememberMeBadge();
        if ($request->request->getBoolean('_remember_me')) {
            $rememberMe->enable();
        }

        // Passport(badge utilisateur, vérification des identifiants, [autres badges])
        return new Passport(
            new UserBadge($email, fn (string $identifier): AuthenticatedUser => $this->userProvider->loadUserByIdentifier($identifier)),
            new CustomCredentials(function (array $credentials, AuthenticatedUser $user): bool {
                if (!$this->passwordHasher->isPasswordValid($user, $credentials['password'])) {
                    return false;
                }
                if (!$user->isActive()) {
                    throw new CustomUserMessageAuthenticationException('Ce compte est désactivé. Contactez un administrateur.');
                }
                if ($user->getBusinessRole() !== $credentials['role']) {
                    // Le rôle vient toujours de la base : l'onglet choisi n'est qu'une aide visuelle
                    $roleTitle = self::ROLE_TITLES[$credentials['role']] ?? 'autorisé';
                    throw new CustomUserMessageAuthenticationException(sprintf('Ce compte n’est pas un compte %s.', $roleTitle));
                }

                return true;
            }, ['password' => $password, 'role' => $selectedRole]),
            [
                new CsrfTokenBadge('authenticate', (string) $request->request->get('_csrf_token', '')),
                $rememberMe,
            ]
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?RedirectResponse
    {
        $user = $token->getUser();
        if (!$user instanceof AuthenticatedUser) {
            return new RedirectResponse($this->urlGenerator->generate('app_home'));
        }

        $this->recordAudit('login_success', $user->getUserIdentifier(), $user->getId(), $request, 'Connexion réussie.');

        if ($user->mustChangePassword()) {
            return new RedirectResponse($this->urlGenerator->generate('app_change_password'));
        }

        $route = match ($user->getBusinessRole()) {
            'administrateur' => 'admin_dashboard',
            'gestionnaire' => 'gestionnaire_home',
            'fournisseur' => 'fournisseur_home',
            default => 'app_home',
        };

        return new RedirectResponse($this->urlGenerator->generate($route));
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): RedirectResponse
    {
        $email = trim((string) $request->request->get('email', ''));
        // Message clair en français (les messages internes de Symfony sont en anglais)
        $message = match (true) {
            $exception instanceof CustomUserMessageAuthenticationException,
            $exception instanceof CustomUserMessageAccountStatusException => $exception->getMessageKey(),
            $exception instanceof TooManyLoginAttemptsAuthenticationException => 'Trop de tentatives échouées. Réessayez dans 15 minutes.',
            $exception instanceof InvalidCsrfTokenException => 'La session du formulaire a expiré. Rechargez la page et réessayez.',
            default => 'E-mail ou mot de passe incorrect.',
        };
        $this->recordAudit('login_failure', $email ?: null, null, $request, $message);
        $request->getSession()->getFlashBag()->add('error', $message);

        return new RedirectResponse($this->getLoginUrl($request));
    }

    protected function getLoginUrl(Request $request): string
    {
        return $this->urlGenerator->generate('app_login');
    }

    private function recordAudit(
        string $action,
        ?string $email,
        ?int $userId,
        Request $request,
        string $details,
    ): void {
        $this->connection->insert('journal_audit', [
            'id_utilisateur' => $userId,
            'email' => $email,
            'action' => $action,
            'entite' => 'authentification',
            'details' => $details,
            'adresse_ip' => $request->getClientIp(),
        ]);
    }
}

<?php

namespace App\Security;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::REQUEST, priority: -1)]
final class PasswordChangeListener
{
    public function __construct(
        private readonly TokenStorageInterface $tokenStorage,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $route = $request->attributes->get('_route');
        $user = $this->tokenStorage->getToken()?->getUser();

        if ($user instanceof AuthenticatedUser && !$user->isActive()) {
            $this->tokenStorage->setToken(null);
            $request->getSession()->invalidate();
            if ($route !== 'app_login') {
                $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_login')));
                return;
            }
        }

        if (in_array($route, ['app_login', 'app_logout', 'app_change_password', 'api_chat'], true)) {
            return;
        }

        if ($user instanceof AuthenticatedUser && $user->mustChangePassword()) {
            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_change_password')));
        }
    }
}

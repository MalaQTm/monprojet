<?php

namespace App\EventSubscriber;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * - Enregistre la date de dernière connexion.
 * - Fait expirer la session après une période d'inactivité (sécurisation des sessions).
 */
class SecuriteSubscriber implements EventSubscriberInterface
{
    public const DELAI_INACTIVITE = 1800; // 30 minutes

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Security $security,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'surConnexion',
            // Après le firewall (priorité 8) pour connaître l'utilisateur.
            KernelEvents::REQUEST => ['verifierInactivite', 7],
        ];
    }

    public function surConnexion(LoginSuccessEvent $event): void
    {
        $utilisateur = $event->getUser();
        if ($utilisateur instanceof Utilisateur) {
            $utilisateur->setDerniereConnexion(new \DateTimeImmutable());
            $this->em->flush();
        }
        $event->getRequest()->getSession()->set('derniere_activite', time());
    }

    public function verifierInactivite(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $request = $event->getRequest();
        if (!$request->hasSession() || $this->security->getUser() === null) {
            return;
        }

        $session = $request->getSession();
        $derniere = $session->get('derniere_activite');
        if ($derniere !== null && (time() - (int) $derniere) > self::DELAI_INACTIVITE) {
            $this->security->logout(false);
            $request->getSession()->getFlashBag()->add('warning', 'Votre session a expiré après 30 minutes d\'inactivité. Veuillez vous reconnecter.');
            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_connexion')));

            return;
        }
        $session->set('derniere_activite', time());
    }
}

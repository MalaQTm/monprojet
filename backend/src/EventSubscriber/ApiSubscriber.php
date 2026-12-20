<?php

namespace App\EventSubscriber;

use App\Exception\OperationRefuseeException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/**
 * Règles communes à toute l'API (/api) consommée par le frontend séparé :
 *  - CORS : seules les origines déclarées dans CORS_ORIGINES (et l'origine de l'API elle-même) sont acceptées,
 *    avec envoi du cookie de session (credentials) ;
 *  - protection contre les requêtes intersites : toute requête qui modifie des données doit porter
 *    l'en-tête X-Requested-With et provenir d'une origine autorisée ;
 *  - erreurs renvoyées en JSON avec un message en français.
 */
class ApiSubscriber implements EventSubscriberInterface
{
    private const METHODES_SURES = ['GET', 'HEAD', 'OPTIONS'];

    /** @var string[] */
    private readonly array $origines;

    public function __construct(
        #[Autowire('%env(default::CORS_ORIGINES)%')] ?string $origines,
        #[Autowire('%kernel.debug%')] private readonly bool $debug,
        private readonly LoggerInterface $logger,
    ) {
        $this->origines = array_values(array_filter(array_map('trim', explode(',', (string) $origines))));
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // Avant le routeur (32) et le pare-feu (8).
            KernelEvents::REQUEST => ['surRequete', 250],
            KernelEvents::RESPONSE => ['surReponse', 0],
            // Après le pare-feu (1), qui traite les erreurs d'authentification et d'accès.
            KernelEvents::EXCEPTION => ['surException', -10],
            LogoutEvent::class => 'surDeconnexion',
        ];
    }

    public function surRequete(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$this->estApi($request)) {
            return;
        }

        $origine = $request->headers->get('Origin');

        // Requête de pré-vérification CORS envoyée par le navigateur.
        if ($request->isMethod('OPTIONS') && $request->headers->has('Access-Control-Request-Method')) {
            if ($origine === null || !$this->origineAutorisee($request, $origine)) {
                $event->setResponse(new Response('', Response::HTTP_FORBIDDEN));

                return;
            }
            $event->setResponse(new Response('', Response::HTTP_NO_CONTENT, [
                'Access-Control-Allow-Methods' => 'GET, POST, PUT, DELETE, OPTIONS',
                'Access-Control-Allow-Headers' => 'Content-Type, X-Requested-With, Accept',
                'Access-Control-Max-Age' => '600',
            ]));

            return;
        }

        if (in_array($request->getMethod(), self::METHODES_SURES, true)) {
            return;
        }
        if ($origine !== null && !$this->origineAutorisee($request, $origine)) {
            $event->setResponse($this->erreur('Origine non autorisée.', Response::HTTP_FORBIDDEN));

            return;
        }
        if ($request->headers->get('X-Requested-With') !== 'XMLHttpRequest') {
            $event->setResponse($this->erreur('Requête refusée : en-tête de sécurité manquant.', Response::HTTP_FORBIDDEN));
        }
    }

    public function surReponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        if (!$this->estApi($request)) {
            return;
        }
        $reponse = $event->getResponse();
        $reponse->headers->set('Vary', 'Origin', false);
        $reponse->headers->set('X-Content-Type-Options', 'nosniff');
        $reponse->headers->set('Cache-Control', 'no-store, private');

        $origine = $request->headers->get('Origin');
        if ($origine !== null && $this->origineAutorisee($request, $origine)) {
            $reponse->headers->set('Access-Control-Allow-Origin', $origine);
            $reponse->headers->set('Access-Control-Allow-Credentials', 'true');
            $reponse->headers->set('Access-Control-Expose-Headers', 'Content-Disposition');
        }
    }

    public function surException(ExceptionEvent $event): void
    {
        if (!$this->estApi($event->getRequest())) {
            return;
        }
        $exception = $event->getThrowable();

        if ($exception instanceof OperationRefuseeException) {
            $event->setResponse($this->erreur($exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY));

            return;
        }

        if ($exception instanceof HttpExceptionInterface) {
            $statut = $exception->getStatusCode();
            $message = match ($statut) {
                Response::HTTP_NOT_FOUND => 'Élément introuvable.',
                Response::HTTP_METHOD_NOT_ALLOWED => 'Méthode HTTP non autorisée pour cette adresse.',
                Response::HTTP_FORBIDDEN => 'Accès refusé.',
                default => $exception->getMessage() ?: 'Requête invalide.',
            };
            $event->setResponse($this->erreur($message, $statut));

            return;
        }

        $this->logger->error('Erreur API : '.$exception->getMessage(), ['exception' => $exception]);
        $donnees = ['message' => 'Une erreur interne est survenue. Réessayez ou contactez l\'administrateur.'];
        if ($this->debug) {
            $donnees['detail'] = $exception->getMessage();
        }
        $event->setResponse(new JsonResponse($donnees, Response::HTTP_INTERNAL_SERVER_ERROR));
    }

    public function surDeconnexion(LogoutEvent $event): void
    {
        $event->setResponse(new JsonResponse(['message' => 'Vous êtes déconnecté.']));
    }

    private function estApi(Request $request): bool
    {
        return str_starts_with($request->getPathInfo(), '/api');
    }

    private function origineAutorisee(Request $request, string $origine): bool
    {
        return $origine === $request->getSchemeAndHttpHost() || in_array($origine, $this->origines, true);
    }

    private function erreur(string $message, int $statut): JsonResponse
    {
        return new JsonResponse(['message' => $message], $statut);
    }
}

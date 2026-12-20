<?php

namespace App\Security;

use App\Api\Normaliseur;
use App\Entity\Utilisateur;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Réponses JSON de la connexion (4.1) : utilisateur connecté et page d'accueil selon le rôle,
 * ou message d'erreur traduit (identifiants invalides, compte désactivé, trop de tentatives).
 */
class ConnexionJsonHandler implements AuthenticationSuccessHandlerInterface, AuthenticationFailureHandlerInterface
{
    public function __construct(
        private readonly Normaliseur $normaliseur,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): Response
    {
        $utilisateur = $token->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            return new JsonResponse(['message' => 'Utilisateur inconnu.'], Response::HTTP_UNAUTHORIZED);
        }

        return new JsonResponse([
            'message' => sprintf('Bienvenue %s.', $utilisateur->getNom()),
            'utilisateur' => $this->normaliseur->utilisateur($utilisateur),
            'accueil' => $utilisateur->isFournisseur() ? '/espace-fournisseur' : '/tableau-de-bord',
        ]);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return new JsonResponse([
            'message' => $this->translator->trans($exception->getMessageKey(), $exception->getMessageData(), 'security'),
        ], Response::HTTP_UNAUTHORIZED);
    }
}

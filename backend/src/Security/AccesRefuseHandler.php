<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Authorization\AccessDeniedHandlerInterface;

/**
 * Rôle insuffisant (RG15) : réponse 403 en JSON.
 */
class AccesRefuseHandler implements AccessDeniedHandlerInterface
{
    public function handle(Request $request, AccessDeniedException $accessDeniedException): ?Response
    {
        return new JsonResponse(
            ['message' => 'Accès refusé : votre rôle ne permet pas d\'effectuer cette opération.', 'code' => 'acces_refuse'],
            Response::HTTP_FORBIDDEN,
        );
    }
}

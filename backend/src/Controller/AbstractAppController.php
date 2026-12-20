<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Contrôleur de base : utilisateur connecté typé et vérification CSRF des actions POST.
 */
abstract class AbstractAppController extends AbstractController
{
    protected function getUtilisateur(): Utilisateur
    {
        $utilisateur = $this->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            throw new AccessDeniedException();
        }

        return $utilisateur;
    }

    /** Vérifie le jeton CSRF d'un formulaire d'action (suppression, changement de statut…). */
    protected function verifierCsrf(Request $request, string $intention): void
    {
        if (!$this->isCsrfTokenValid($intention, (string) $request->request->get('_token'))) {
            throw new AccessDeniedException('Jeton de sécurité invalide. Rechargez la page et réessayez.');
        }
    }

    protected function entierPositif(mixed $valeur, int $defaut = 1): int
    {
        $n = filter_var($valeur, FILTER_VALIDATE_INT);

        return $n !== false && $n > 0 ? $n : $defaut;
    }

    protected function dateDepuisRequete(?string $valeur): ?\DateTimeImmutable
    {
        if (!$valeur) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);

        return $date ?: null;
    }
}

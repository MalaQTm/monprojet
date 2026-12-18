<?php

namespace App\Controller;

use App\Security\AuthenticatedUser;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(Request $request): Response
    {
        $user = $this->getUser();
        if ($user instanceof AuthenticatedUser) {
            return $this->redirectToRoute(match ($user->getBusinessRole()) {
                'administrateur' => 'admin_dashboard',
                'gestionnaire' => 'gestionnaire_home',
                'fournisseur' => 'fournisseur_home',
                default => 'app_home',
            });
        }

        return $this->render('security/login.html.twig', [
            'last_username' => $request->getSession()->get('_security.last_username', ''),
        ]);
    }

    #[Route('/change-password', name: 'app_change_password', methods: ['GET', 'POST'])]
    public function changePassword(
        Request $request,
        Connection $connection,
        UserPasswordHasherInterface $passwordHasher,
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof AuthenticatedUser) {
            return $this->redirectToRoute('app_login');
        }

        if ($request->isMethod('POST')) {
            $password = (string) $request->request->get('new_password', '');
            $confirmation = (string) $request->request->get('confirm_password', '');

            if (!$this->isCsrfTokenValid('change_password', (string) $request->request->get('_csrf_token', ''))) {
                $this->addFlash('error', 'La session du formulaire a expiré. Réessayez.');
            } elseif (strlen($password) < 12) {
                $this->addFlash('error', 'Le nouveau mot de passe doit contenir au moins 12 caractères.');
            } elseif ($password !== $confirmation) {
                $this->addFlash('error', 'Les deux mots de passe ne correspondent pas.');
            } else {
                $connection->update('utilisateur', [
                    'mot_de_passe' => $passwordHasher->hashPassword($user, $password),
                    'must_change_password' => 0,
                ], ['id_utilisateur' => $user->getId()]);
                $connection->insert('journal_audit', [
                    'id_utilisateur' => $user->getId(),
                    'email' => $user->getUserIdentifier(),
                    'action' => 'password_changed',
                    'entite' => 'authentification',
                    'details' => 'Mot de passe provisoire remplacé.',
                    'adresse_ip' => $request->getClientIp(),
                ]);
                $this->addFlash('success', 'Votre mot de passe a été modifié.');

                return $this->redirectToRoute(match ($user->getBusinessRole()) {
                    'administrateur' => 'admin_dashboard',
                    'gestionnaire' => 'gestionnaire_home',
                    'fournisseur' => 'fournisseur_home',
                    default => 'app_home',
                });
            }
        }

        return $this->render('security/change_password.html.twig');
    }

    #[Route('/logout', name: 'app_logout', methods: ['GET', 'POST'])]
    public function logout(): never
    {
        throw new \LogicException('Cette route est interceptée par le pare-feu Symfony.');
    }
}

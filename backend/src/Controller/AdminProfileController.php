<?php

namespace App\Controller;

use App\Security\AuthenticatedUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class AdminProfileController extends AbstractAdminController
{
    #[Route('/admin/profil', name: 'admin_profile', methods: ['GET'])]
    public function index(): Response
    {
        $user = $this->currentUser();

        return $this->renderAdmin('admin/profile.html.twig', [
            'profile' => $this->connection->fetchAssociative(
                'SELECT prenom, nom, email, role FROM utilisateur WHERE id_utilisateur = ?',
                [$user->getId()]
            ),
            'last_login' => $this->connection->fetchAssociative(
                "SELECT date_action, adresse_ip FROM journal_audit
                 WHERE id_utilisateur = ? AND action = 'login_success'
                 ORDER BY date_action DESC LIMIT 1 OFFSET 1",
                [$user->getId()]
            ),
            'activity' => $this->connection->fetchAllAssociative(
                'SELECT action, details, date_action FROM journal_audit
                 WHERE id_utilisateur = ? ORDER BY date_action DESC, id_audit DESC LIMIT 8',
                [$user->getId()]
            ),
            'counts' => $this->connection->fetchAssociative(
                'SELECT
                    (SELECT COUNT(*) FROM mouvement_stock WHERE id_utilisateur = :id) AS movements,
                    (SELECT COUNT(*) FROM commande_etape_historique WHERE id_utilisateur = :id) AS order_steps,
                    (SELECT COUNT(*) FROM journal_audit WHERE id_utilisateur = :id) AS actions',
                ['id' => $user->getId()]
            ),
            'labels' => AdminAuditController::ACTION_LABELS,
            'page_title' => 'Mon profil',
            'active_section' => 'profil',
        ]);
    }

    #[Route('/admin/profil', name: 'admin_profile_update', methods: ['POST'])]
    public function update(Request $request, UserPasswordHasherInterface $hasher): Response
    {
        $user = $this->currentUser();
        if (!$this->isCsrfTokenValid('profile_update', (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $firstName = trim((string) $request->request->get('prenom', ''));
        $lastName = trim((string) $request->request->get('nom', ''));
        $email = mb_strtolower(trim((string) $request->request->get('email', '')));

        $errors = [];
        if ($firstName === '' || mb_strlen($firstName) > 100 || $lastName === '' || mb_strlen($lastName) > 100) {
            $errors[] = 'Le prénom et le nom sont obligatoires (100 caractères maximum).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors[] = 'Saisissez une adresse e-mail valide.';
        } elseif ($this->connection->fetchOne(
            'SELECT 1 FROM utilisateur WHERE email = ? AND id_utilisateur <> ?',
            [$email, $user->getId()]
        )) {
            $errors[] = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
        }
        if (!$hasher->isPasswordValid($user, (string) $request->request->get('current_password', ''))) {
            $errors[] = 'Le mot de passe actuel est incorrect.';
        }
        if ($errors !== []) {
            foreach ($errors as $error) {
                $this->addFlash('error', $error);
            }
            return $this->redirectToRoute('admin_profile');
        }

        $emailChanged = $email !== mb_strtolower($user->getUserIdentifier());
        $this->connection->update('utilisateur', ['prenom' => $firstName, 'nom' => $lastName, 'email' => $email], ['id_utilisateur' => $user->getId()]);
        $this->connection->insert('journal_audit', [
            'id_utilisateur' => $user->getId(),
            'email' => $email,
            'action' => 'profile_updated',
            'entite' => 'utilisateur',
            'id_entite' => $user->getId(),
            'details' => $emailChanged
                ? sprintf('Profil modifié, e-mail %s → %s.', $user->getUserIdentifier(), $email)
                : 'Nom et prénom mis à jour.',
            'adresse_ip' => $request->getClientIp(),
        ]);

        if ($emailChanged) {
            // L'identifiant de connexion a changé : Symfony ferme la session à la requête suivante
            $this->addFlash('success', 'Votre e-mail a été modifié. Reconnectez-vous avec la nouvelle adresse.');
            return $this->redirectToRoute('app_login');
        }
        $this->addFlash('success', 'Votre profil a été mis à jour.');

        return $this->redirectToRoute('admin_profile');
    }

    #[Route('/admin/profil/mot-de-passe', name: 'admin_profile_password', methods: ['POST'])]
    public function changePassword(Request $request, UserPasswordHasherInterface $hasher): Response
    {
        $user = $this->currentUser();
        if (!$this->isCsrfTokenValid('profile_password', (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $current = (string) $request->request->get('current_password', '');
        $new = (string) $request->request->get('new_password', '');
        $confirm = (string) $request->request->get('confirm_password', '');

        $error = match (true) {
            !$hasher->isPasswordValid($user, $current) => 'Le mot de passe actuel est incorrect.',
            strlen($new) < 12 => 'Le nouveau mot de passe doit contenir au moins 12 caractères.',
            !preg_match('/[a-z]/', $new) || !preg_match('/[A-Z]/', $new) || !preg_match('/\d/', $new) => 'Le nouveau mot de passe doit contenir une minuscule, une majuscule et un chiffre.',
            $new !== $confirm => 'Les deux mots de passe ne correspondent pas.',
            $new === $current => 'Le nouveau mot de passe doit être différent de l’actuel.',
            default => null,
        };
        if ($error !== null) {
            $this->addFlash('error', $error);
            return $this->redirectToRoute('admin_profile');
        }

        $this->connection->update('utilisateur', [
            'mot_de_passe' => $hasher->hashPassword($user, $new),
            'must_change_password' => 0,
        ], ['id_utilisateur' => $user->getId()]);
        $this->connection->insert('journal_audit', [
            'id_utilisateur' => $user->getId(),
            'email' => $user->getUserIdentifier(),
            'action' => 'password_changed',
            'entite' => 'authentification',
            'details' => 'Mot de passe modifié depuis le profil.',
            'adresse_ip' => $request->getClientIp(),
        ]);

        // Le hash a changé : la session actuelle est invalidée, il faut se reconnecter
        $this->addFlash('success', 'Mot de passe modifié. Reconnectez-vous avec votre nouveau mot de passe.');

        return $this->redirectToRoute('app_login');
    }

    private function currentUser(): AuthenticatedUser
    {
        $user = $this->getUser();
        if (!$user instanceof AuthenticatedUser) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}

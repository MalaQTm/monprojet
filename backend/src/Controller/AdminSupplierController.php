<?php

namespace App\Controller;

use App\Security\AuthenticatedUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class AdminSupplierController extends AbstractAdminController
{
    #[Route('/admin/fournisseurs', name: 'admin_suppliers', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim((string) $request->query->get('q', ''));
        $city = trim((string) $request->query->get('city', ''));
        $status = (string) $request->query->get('status', '');

        $sql = 'SELECT f.id_fournisseur, f.raison_sociale, f.ice, f.personne_contact, f.telephone,
                       f.email_professionnel, f.adresse, f.ville, f.actif,
                       COUNT(DISTINCT p.id_produit) AS products_count,
                       COUNT(DISTINCT c.id_commande) AS orders_count
                FROM fournisseur f
                INNER JOIN utilisateur u ON u.id_utilisateur = f.id_fournisseur
                LEFT JOIN produit p ON p.id_fournisseur = f.id_fournisseur
                LEFT JOIN commande c ON c.id_utilisateur = f.id_fournisseur
                WHERE 1 = 1';
        $params = [];
        if ($query !== '') {
            $sql .= ' AND (f.raison_sociale LIKE ? OR f.ice LIKE ? OR f.email_professionnel LIKE ?)';
            array_push($params, '%'.$query.'%', '%'.$query.'%', '%'.$query.'%');
        }
        if ($city !== '') {
            $sql .= ' AND f.ville = ?';
            $params[] = $city;
        }
        if ($status === 'active') {
            $sql .= ' AND f.actif = 1 AND u.statut = 1';
        } elseif ($status === 'inactive') {
            $sql .= ' AND (f.actif = 0 OR u.statut = 0)';
        }
        $sql .= ' GROUP BY f.id_fournisseur ORDER BY f.raison_sociale';

        $selectedId = max(0, (int) $request->query->get('details', 0));
        $details = null;
        if ($selectedId > 0) {
            $details = $this->connection->fetchAssociative(
                'SELECT f.*, u.statut AS account_active, u.must_change_password
                 FROM fournisseur f INNER JOIN utilisateur u ON u.id_utilisateur = f.id_fournisseur
                 WHERE f.id_fournisseur = ?',
                [$selectedId]
            );
            if ($details !== false) {
                $details['products'] = $this->connection->fetchAllAssociative(
                    'SELECT nom, reference, stock_actuel FROM produit WHERE id_fournisseur = ? ORDER BY nom LIMIT 20',
                    [$selectedId]
                );
                $details['orders'] = $this->connection->fetchAllAssociative(
                    'SELECT id_commande, reference, date_commande, montant_total, etape
                     FROM commande WHERE id_utilisateur = ? ORDER BY date_commande DESC LIMIT 10',
                    [$selectedId]
                );
                $details['total_paid'] = $this->connection->fetchOne(
                    "SELECT COALESCE(SUM(p.montant), 0)
                     FROM paiement p INNER JOIN commande c ON c.id_commande = p.id_commande
                     WHERE c.id_utilisateur = ? AND p.statut = 'paye'",
                    [$selectedId]
                );
            } else {
                $details = null;
            }
        }

        return $this->renderAdmin('admin/suppliers.html.twig', [
            'suppliers' => $this->connection->fetchAllAssociative($sql, $params),
            'cities' => $this->connection->fetchFirstColumn('SELECT DISTINCT ville FROM fournisseur WHERE ville IS NOT NULL AND ville <> \'\' ORDER BY ville'),
            'filters' => ['q' => $query, 'city' => $city, 'status' => $status],
            'details' => $details,
            'page_title' => 'Fournisseurs',
            'active_section' => 'fournisseurs',
        ]);
    }

    #[Route('/admin/fournisseurs/enregistrer', name: 'admin_supplier_save', methods: ['POST'])]
    public function save(Request $request, UserPasswordHasherInterface $passwordHasher): Response
    {
        $admin = $this->getUser();
        if (!$admin instanceof AuthenticatedUser) {
            throw $this->createAccessDeniedException();
        }
        if (!$this->isCsrfTokenValid('supplier_save', (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $id = max(0, (int) $request->request->get('id_fournisseur', 0));
        $company = trim((string) $request->request->get('raison_sociale', ''));
        $ice = strtoupper(trim((string) $request->request->get('ice', '')));
        $contact = trim((string) $request->request->get('personne_contact', ''));
        $phone = trim((string) $request->request->get('telephone', ''));
        $email = mb_strtolower(trim((string) $request->request->get('email_professionnel', '')));
        $address = trim((string) $request->request->get('adresse', ''));
        $city = trim((string) $request->request->get('ville', ''));
        $temporaryPassword = (string) $request->request->get('mot_de_passe', '');

        $errors = [];
        if ($company === '' || mb_strlen($company) > 150) {
            $errors[] = 'La raison sociale est obligatoire (150 caractères maximum).';
        }
        if ($ice === '' || mb_strlen($ice) > 30) {
            $errors[] = 'L’ICE est obligatoire (30 caractères maximum).';
        }
        if ($contact === '' || mb_strlen($contact) > 100) {
            $errors[] = 'La personne de contact est obligatoire.';
        }
        if ($phone === '' || mb_strlen($phone) > 30 || !preg_match('/^[+0-9().\-\s]{6,30}$/', $phone)) {
            $errors[] = 'Saisissez un numéro de téléphone valide.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors[] = 'Saisissez un e-mail professionnel valide.';
        }
        if ($address === '' || mb_strlen($address) > 255 || $city === '' || mb_strlen($city) > 100) {
            $errors[] = 'L’adresse et la ville sont obligatoires.';
        }
        if ($id === 0 && strlen($temporaryPassword) < 12) {
            $errors[] = 'Le mot de passe provisoire doit contenir au moins 12 caractères.';
        } elseif ($temporaryPassword !== '' && strlen($temporaryPassword) < 12) {
            $errors[] = 'Le mot de passe provisoire doit contenir au moins 12 caractères.';
        }
        if ($this->connection->fetchOne('SELECT 1 FROM fournisseur WHERE ice = ? AND id_fournisseur <> ?', [$ice, $id])) {
            $errors[] = 'Cet ICE est déjà associé à un fournisseur.';
        }
        if ($this->connection->fetchOne('SELECT 1 FROM utilisateur WHERE email = ? AND id_utilisateur <> ?', [$email, $id])) {
            $errors[] = 'Cet e-mail est déjà utilisé par un compte.';
        }
        if ($id > 0 && !$this->connection->fetchOne('SELECT 1 FROM fournisseur WHERE id_fournisseur = ?', [$id])) {
            $errors[] = 'Le fournisseur demandé n’existe plus.';
        }

        if ($errors !== []) {
            foreach ($errors as $error) {
                $this->addFlash('error', $error);
            }
            return $this->redirectToRoute('admin_suppliers');
        }

        $this->connection->transactional(function () use (
            $id,
            $company,
            $ice,
            $contact,
            $phone,
            $email,
            $address,
            $city,
            $temporaryPassword,
            $passwordHasher,
            $admin
        ): void {
            $hashedPassword = null;
            if ($temporaryPassword !== '') {
                $passwordUser = new AuthenticatedUser(
                    $id,
                    $email,
                    '',
                    'fournisseur',
                    true,
                    true,
                    $contact,
                    $company
                );
                $hashedPassword = $passwordHasher->hashPassword($passwordUser, $temporaryPassword);
            }

            if ($id > 0) {
                $supplierValues = [
                    'raison_sociale' => $company,
                    'ice' => $ice,
                    'personne_contact' => $contact,
                    'telephone' => $phone,
                    'email_professionnel' => $email,
                    'adresse' => $address,
                    'ville' => $city,
                ];
                $this->connection->update('fournisseur', $supplierValues, ['id_fournisseur' => $id]);
                $userValues = ['nom' => $company, 'prenom' => $contact, 'email' => $email];
                if ($hashedPassword !== null) {
                    $userValues['mot_de_passe'] = $hashedPassword;
                    $userValues['must_change_password'] = 1;
                }
                $this->connection->update('utilisateur', $userValues, ['id_utilisateur' => $id]);
                $supplierId = $id;
                $action = $hashedPassword === null ? 'supplier_updated' : 'supplier_password_reset';
            } else {
                $this->connection->insert('utilisateur', [
                    'nom' => $company,
                    'prenom' => $contact,
                    'email' => $email,
                    'mot_de_passe' => $hashedPassword,
                    'role' => 'fournisseur',
                    'statut' => 1,
                    'must_change_password' => 1,
                ]);
                $supplierId = (int) $this->connection->lastInsertId();
                $this->connection->insert('fournisseur', [
                    'id_fournisseur' => $supplierId,
                    'raison_sociale' => $company,
                    'ice' => $ice,
                    'personne_contact' => $contact,
                    'telephone' => $phone,
                    'email_professionnel' => $email,
                    'adresse' => $address,
                    'ville' => $city,
                    'actif' => 1,
                ]);
                $action = 'supplier_created';
            }

            $this->connection->insert('journal_audit', [
                'id_utilisateur' => $admin->getId(),
                'email' => $admin->getUserIdentifier(),
                'action' => $action,
                'entite' => 'fournisseur',
                'id_entite' => $supplierId,
                'details' => sprintf('Fournisseur %s enregistré.', $company),
            ]);
        });

        $this->addFlash('success', $id > 0 ? 'Les informations du fournisseur ont été mises à jour.' : 'Le fournisseur et son compte ont été créés.');

        return $this->redirectToRoute('admin_suppliers');
    }

    #[Route('/admin/fournisseurs/{id}/statut', name: 'admin_supplier_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggleStatus(int $id, Request $request): Response
    {
        $admin = $this->getUser();
        if (!$admin instanceof AuthenticatedUser) {
            throw $this->createAccessDeniedException();
        }
        if (!$this->isCsrfTokenValid('supplier_status_'.$id, (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $row = $this->connection->fetchAssociative(
            'SELECT raison_sociale, actif FROM fournisseur WHERE id_fournisseur = ?',
            [$id]
        );
        if ($row === false) {
            $this->addFlash('error', 'Ce fournisseur n’existe plus.');
            return $this->redirectToRoute('admin_suppliers');
        }
        $newStatus = (int) !$row['actif'];

        $this->connection->transactional(function () use ($id, $newStatus, $row, $admin): void {
            $this->connection->update('fournisseur', ['actif' => $newStatus], ['id_fournisseur' => $id]);
            $this->connection->update('utilisateur', ['statut' => $newStatus], ['id_utilisateur' => $id]);
            $this->connection->insert('journal_audit', [
                'id_utilisateur' => $admin->getId(),
                'email' => $admin->getUserIdentifier(),
                'action' => $newStatus ? 'supplier_activated' : 'supplier_deactivated',
                'entite' => 'fournisseur',
                'id_entite' => $id,
                'details' => sprintf('Compte fournisseur %s %s.', $row['raison_sociale'], $newStatus ? 'activé' : 'désactivé'),
            ]);
        });

        $this->addFlash('success', $newStatus ? 'Le compte fournisseur a été activé.' : 'Le compte fournisseur a été désactivé.');

        return $this->redirectToRoute('admin_suppliers');
    }
}

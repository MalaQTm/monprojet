<?php

namespace App\Controller;

use App\Security\AuthenticatedUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AdminCategoryController extends AbstractAdminController
{
    #[Route('/admin/categories', name: 'admin_categories', methods: ['GET'])]
    public function index(): Response
    {
        $categories = $this->connection->fetchAllAssociative(
            'SELECT c.id_categorie, c.nom, c.description, COUNT(p.id_produit) AS products_count
             FROM categorie c
             LEFT JOIN produit p ON p.id_categorie = c.id_categorie AND p.actif = 1
             GROUP BY c.id_categorie, c.nom, c.description
             ORDER BY c.nom'
        );

        return $this->renderAdmin('admin/categories.html.twig', [
            'categories' => $categories,
            'page_title' => 'Catégories',
            'active_section' => 'categories',
        ]);
    }

    #[Route('/admin/categories/enregistrer', name: 'admin_category_save', methods: ['POST'])]
    public function save(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof AuthenticatedUser) {
            throw $this->createAccessDeniedException();
        }
        if (!$this->isCsrfTokenValid('category_save', (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $id = max(0, (int) $request->request->get('id_categorie', 0));
        $name = trim((string) $request->request->get('nom', ''));
        $description = trim((string) $request->request->get('description', ''));

        if ($name === '' || mb_strlen($name) > 100) {
            $this->addFlash('error', 'Le nom de la catégorie est obligatoire (100 caractères maximum).');
            return $this->redirectToRoute('admin_categories');
        }
        if ($this->connection->fetchOne(
            'SELECT 1 FROM categorie WHERE nom = ? AND id_categorie <> ?',
            [$name, $id]
        )) {
            $this->addFlash('error', 'Une catégorie porte déjà ce nom.');
            return $this->redirectToRoute('admin_categories');
        }

        if ($id > 0) {
            $exists = $this->connection->fetchOne('SELECT 1 FROM categorie WHERE id_categorie = ?', [$id]);
            if (!$exists) {
                $this->addFlash('error', 'La catégorie demandée n’existe plus.');
                return $this->redirectToRoute('admin_categories');
            }
            $this->connection->update('categorie', [
                'nom' => $name,
                'description' => $description !== '' ? $description : null,
            ], ['id_categorie' => $id]);
            $action = 'category_updated';
            $categoryId = $id;
        } else {
            $this->connection->insert('categorie', [
                'nom' => $name,
                'description' => $description !== '' ? $description : null,
            ]);
            $categoryId = (int) $this->connection->lastInsertId();
            $action = 'category_created';
        }

        $this->recordAudit($user, $action, 'categorie', $categoryId, sprintf('Catégorie %s.', $name));
        $this->addFlash('success', $id > 0 ? 'La catégorie a été modifiée.' : 'La catégorie a été créée.');

        return $this->redirectToRoute('admin_categories');
    }

    #[Route('/admin/categories/{id}/supprimer', name: 'admin_category_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof AuthenticatedUser) {
            throw $this->createAccessDeniedException();
        }
        if (!$this->isCsrfTokenValid('category_delete_'.$id, (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $category = $this->connection->fetchAssociative(
            'SELECT nom FROM categorie WHERE id_categorie = ?',
            [$id]
        );
        if ($category === false) {
            $this->addFlash('error', 'Cette catégorie n’existe plus.');
            return $this->redirectToRoute('admin_categories');
        }

        $productCount = (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM produit WHERE id_categorie = ?',
            [$id]
        );
        if ($productCount > 0) {
            $this->addFlash('error', sprintf('Suppression impossible : %d produit(s) sont encore liés à cette catégorie.', $productCount));
            return $this->redirectToRoute('admin_categories');
        }

        $this->connection->delete('categorie', ['id_categorie' => $id]);
        $this->recordAudit($user, 'category_deleted', 'categorie', $id, sprintf('Catégorie %s supprimée.', $category['nom']));
        $this->addFlash('success', 'La catégorie a été supprimée.');

        return $this->redirectToRoute('admin_categories');
    }
}

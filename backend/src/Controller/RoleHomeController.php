<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class RoleHomeController extends AbstractController
{
    #[Route('/gestionnaire', name: 'gestionnaire_home', methods: ['GET'])]
    public function manager(): Response
    {
        return $this->render('security/coming_soon.html.twig', [
            'role_title' => 'Espace gestionnaire',
            'role_icon' => 'bi-person-gear',
        ]);
    }

    #[Route('/fournisseur', name: 'fournisseur_home', methods: ['GET'])]
    public function supplier(): Response
    {
        return $this->render('security/coming_soon.html.twig', [
            'role_title' => 'Espace fournisseur',
            'role_icon' => 'bi-truck',
        ]);
    }
}

<?php

namespace App\Controller;

use App\Repository\ProduitRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Alertes de stock faible (4.7, RG09).
 */
#[IsGranted('ROLE_GESTIONNAIRE')]
class AlerteController extends AbstractAppController
{
    #[Route('/alertes', name: 'app_alertes', methods: ['GET'])]
    public function index(ProduitRepository $produits): Response
    {
        $alertes = $produits->findEnAlerte();

        return $this->render('alerte/index.html.twig', [
            'alertes' => $alertes,
            'nb_ruptures' => count(array_filter($alertes, fn ($p) => $p->isEnRupture())),
        ]);
    }
}

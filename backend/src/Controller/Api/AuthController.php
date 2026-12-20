<?php

namespace App\Controller\Api;

use App\Repository\NotificationRepository;
use App\Repository\ProduitRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Authentification (4.1) et informations de session pour le frontend.
 */
class AuthController extends AbstractApiController
{
    /** Présentation de l'API (accessible sans connexion). */
    #[Route('/', name: 'api_racine', methods: ['GET'])]
    #[Route('/api', name: 'api_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->json([
            'application' => 'TechnoPlus — API de gestion de stock',
            'version' => '2.0',
            'documentation' => 'Voir README.md (section API). L\'interface est servie par le dossier frontend/.',
        ]);
    }

    /** Intercepté par le pare-feu (json_login) : voir App\Security\ConnexionJsonHandler. */
    #[Route('/api/connexion', name: 'api_connexion', methods: ['POST'])]
    public function connexion(): never
    {
        throw new \LogicException('Intercepté par le pare-feu de sécurité.');
    }

    /** Intercepté par le pare-feu (logout) : la session est détruite. */
    #[Route('/api/deconnexion', name: 'api_deconnexion', methods: ['POST'])]
    public function deconnexion(): never
    {
        throw new \LogicException('Intercepté par le pare-feu de sécurité.');
    }

    /** Utilisateur connecté, compteurs du menu et dernières notifications. */
    #[Route('/api/moi', name: 'api_moi', methods: ['GET'])]
    public function moi(NotificationRepository $notifications, ProduitRepository $produits): JsonResponse
    {
        $utilisateur = $this->getUtilisateur();

        return $this->json([
            'utilisateur' => $this->normaliseur()->utilisateur($utilisateur),
            'accueil' => $utilisateur->isFournisseur() ? '/espace-fournisseur' : '/tableau-de-bord',
            'compteurs' => [
                'notificationsNonLues' => $notifications->countNonLues($utilisateur),
                'alertes' => $this->isGranted('ROLE_GESTIONNAIRE') ? $produits->countEnAlerte() : 0,
            ],
            'notifications' => array_map($this->normaliseur()->notification(...), $notifications->findDernieres($utilisateur, 6)),
        ]);
    }
}

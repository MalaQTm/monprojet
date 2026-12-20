<?php

namespace App\Controller;

use App\Form\ChangementMotDePasseType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Profil de l'utilisateur connecté et changement de mot de passe.
 */
class ProfilController extends AbstractAppController
{
    #[Route('/profil', name: 'app_profil', methods: ['GET', 'POST'])]
    public function index(Request $request, UserPasswordHasherInterface $hasher, EntityManagerInterface $em): Response
    {
        if ($this->isGranted('ROLE_FOURNISSEUR')) {
            return $this->redirectToRoute('app_espace_fournisseur_profil');
        }

        $utilisateur = $this->getUtilisateur();
        $form = $this->createForm(ChangementMotDePasseType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $utilisateur->setMotDePasse($hasher->hashPassword($utilisateur, $form->get('nouveauMotDePasse')->getData()));
            $em->flush();
            $this->addFlash('success', 'Votre mot de passe a été modifié.');

            return $this->redirectToRoute('app_profil');
        }

        return $this->render('profil/index.html.twig', ['form' => $form, 'utilisateur' => $utilisateur],
            new Response(status: $form->isSubmitted() ? 422 : 200));
    }
}

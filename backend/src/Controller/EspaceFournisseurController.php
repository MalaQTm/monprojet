<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\Fournisseur;
use App\Exception\OperationRefuseeException;
use App\Form\ChangementMotDePasseType;
use App\Form\ExpeditionType;
use App\Form\FournisseurType;
use App\Pagination\Pagination;
use App\Repository\CommandeRepository;
use App\Repository\FactureRepository;
use App\Repository\PaiementRepository;
use App\Service\CommandeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Espace fournisseur (section 3) : commandes reçues, préparation, expédition, factures, paiements et profil.
 * Un fournisseur ne voit que ses propres données.
 */
#[Route('/espace-fournisseur')]
#[IsGranted('ROLE_FOURNISSEUR')]
class EspaceFournisseurController extends AbstractAppController
{
    public function __construct(private readonly CommandeService $service)
    {
    }

    #[Route('', name: 'app_espace_fournisseur', methods: ['GET'])]
    public function tableauDeBord(CommandeRepository $commandes, FactureRepository $factures, PaiementRepository $paiements): Response
    {
        $fournisseur = $this->getFournisseur();

        return $this->render('espace_fournisseur/tableau_de_bord.html.twig', [
            'fournisseur' => $fournisseur,
            'compteurs' => $commandes->compterParStatut($fournisseur),
            'dernieres_commandes' => $commandes->filtrerQB(null, $fournisseur)->setMaxResults(6)->getQuery()->getResult(),
            'total_impaye' => $factures->totalImpaye($fournisseur),
            'total_paye' => $paiements->totalPour($fournisseur),
        ]);
    }

    #[Route('/commandes', name: 'app_espace_fournisseur_commandes', methods: ['GET'])]
    public function commandes(Request $request, CommandeRepository $commandes): Response
    {
        $statut = (string) $request->query->get('statut', '');

        return $this->render('espace_fournisseur/commandes.html.twig', [
            'pagination' => Pagination::paginer($commandes->filtrerQB($statut ?: null, $this->getFournisseur()), $this->entierPositif($request->query->get('page')), 15),
            'compteurs' => $commandes->compterParStatut($this->getFournisseur()),
            'filtres' => ['statut' => $statut],
        ]);
    }

    #[Route('/commandes/{id}', name: 'app_espace_fournisseur_commande', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function commande(Commande $commande): Response
    {
        $this->verifierProprietaire($commande);

        return $this->render('espace_fournisseur/commande.html.twig', [
            'commande' => $commande,
            'form_expedition' => $this->createForm(ExpeditionType::class, null, [
                'action' => $this->generateUrl('app_espace_fournisseur_expedier', ['id' => $commande->getId()]),
            ]),
        ]);
    }

    #[Route('/commandes/{id}/confirmer', name: 'app_espace_fournisseur_confirmer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function confirmer(Request $request, Commande $commande): Response
    {
        return $this->action($request, $commande, 'confirmer', fn () => $this->service->confirmer($commande), 'Commande confirmée. TechnoPlus a été informé.');
    }

    #[Route('/commandes/{id}/preparer', name: 'app_espace_fournisseur_preparer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function preparer(Request $request, Commande $commande): Response
    {
        return $this->action($request, $commande, 'preparer', fn () => $this->service->preparer($commande), 'La commande est maintenant en préparation.');
    }

    #[Route('/commandes/{id}/refuser', name: 'app_espace_fournisseur_refuser', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function refuser(Request $request, Commande $commande): Response
    {
        $motif = mb_substr(trim((string) $request->request->get('motif', '')), 0, 255);

        return $this->action($request, $commande, 'refuser', fn () => $this->service->refuser($commande, $motif ?: null), 'La commande a été refusée.');
    }

    #[Route('/commandes/{id}/expedier', name: 'app_espace_fournisseur_expedier', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function expedier(Request $request, Commande $commande): Response
    {
        $this->verifierProprietaire($commande);
        $form = $this->createForm(ExpeditionType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->service->expedier($commande, $form->get('datePrevue')->getData(), $form->get('commentaire')->getData());
                $this->addFlash('success', 'Expédition confirmée. TechnoPlus a été informé de la date de livraison prévue.');
            } catch (OperationRefuseeException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        } else {
            foreach ($form->getErrors(true) as $erreur) {
                $this->addFlash('danger', $erreur->getMessage());
            }
        }

        return $this->redirectToRoute('app_espace_fournisseur_commande', ['id' => $commande->getId()]);
    }

    #[Route('/factures', name: 'app_espace_fournisseur_factures', methods: ['GET'])]
    public function factures(FactureRepository $factures): Response
    {
        return $this->render('espace_fournisseur/factures.html.twig', [
            'factures' => $factures->findPourFournisseur($this->getFournisseur()),
            'total_impaye' => $factures->totalImpaye($this->getFournisseur()),
        ]);
    }

    #[Route('/paiements', name: 'app_espace_fournisseur_paiements', methods: ['GET'])]
    public function paiements(PaiementRepository $paiements): Response
    {
        return $this->render('espace_fournisseur/paiements.html.twig', [
            'paiements' => $paiements->findPourFournisseur($this->getFournisseur()),
            'total_paye' => $paiements->totalPour($this->getFournisseur()),
        ]);
    }

    #[Route('/profil', name: 'app_espace_fournisseur_profil', methods: ['GET', 'POST'])]
    public function profil(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        $fournisseur = $this->getFournisseur();
        $formProfil = $this->createForm(FournisseurType::class, $fournisseur, ['espace_fournisseur' => true]);
        $formProfil->handleRequest($request);
        if ($formProfil->isSubmitted() && $formProfil->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Vos coordonnées ont été mises à jour.');

            return $this->redirectToRoute('app_espace_fournisseur_profil');
        }

        $formMotDePasse = $this->createForm(ChangementMotDePasseType::class);
        $formMotDePasse->handleRequest($request);
        if ($formMotDePasse->isSubmitted() && $formMotDePasse->isValid()) {
            $utilisateur = $this->getUtilisateur();
            $utilisateur->setMotDePasse($hasher->hashPassword($utilisateur, $formMotDePasse->get('nouveauMotDePasse')->getData()));
            $em->flush();
            $this->addFlash('success', 'Votre mot de passe a été modifié.');

            return $this->redirectToRoute('app_espace_fournisseur_profil');
        }

        if ($formProfil->isSubmitted() && !$formProfil->isValid()) {
            $em->refresh($fournisseur);
        }

        return $this->render('espace_fournisseur/profil.html.twig', [
            'form_profil' => $formProfil,
            'form_mot_de_passe' => $formMotDePasse,
            'fournisseur' => $fournisseur,
        ], new Response(status: ($formProfil->isSubmitted() || $formMotDePasse->isSubmitted()) ? 422 : 200));
    }

    private function action(Request $request, Commande $commande, string $intention, callable $traitement, string $succes): Response
    {
        $this->verifierProprietaire($commande);
        $this->verifierCsrf($request, $intention.'-commande-'.$commande->getId());
        try {
            $traitement();
            $this->addFlash('success', $succes);
        } catch (OperationRefuseeException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_espace_fournisseur_commande', ['id' => $commande->getId()]);
    }

    private function getFournisseur(): Fournisseur
    {
        $fournisseur = $this->getUtilisateur()->getFournisseur();
        if ($fournisseur === null) {
            throw $this->createAccessDeniedException('Aucun fournisseur n\'est rattaché à ce compte.');
        }

        return $fournisseur;
    }

    /** Empêche un fournisseur de consulter la commande d'un autre fournisseur. */
    private function verifierProprietaire(Commande $commande): void
    {
        if ($commande->getFournisseur()?->getId() !== $this->getFournisseur()->getId()) {
            throw $this->createNotFoundException('Commande introuvable.');
        }
    }
}

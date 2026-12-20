<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Paiement;
use App\Exception\OperationRefuseeException;
use App\Form\CommandeType;
use App\Form\PaiementType;
use App\Pagination\Pagination;
use App\Repository\CommandeRepository;
use App\Repository\FournisseurRepository;
use App\Service\CommandeService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Commandes fournisseurs côté TechnoPlus (création, suivi, réception, paiements).
 */
#[Route('/commandes')]
#[IsGranted('ROLE_GESTIONNAIRE')]
class CommandeController extends AbstractAppController
{
    public function __construct(private readonly CommandeService $service)
    {
    }

    #[Route('', name: 'app_commande_index', methods: ['GET'])]
    public function index(Request $request, CommandeRepository $commandes, FournisseurRepository $fournisseurs): Response
    {
        $statut = (string) $request->query->get('statut', '');
        $fournisseur = $request->query->get('fournisseur') ? $fournisseurs->find($this->entierPositif($request->query->get('fournisseur'), 0)) : null;
        $recherche = trim((string) $request->query->get('q', ''));

        return $this->render('commande/index.html.twig', [
            'pagination' => Pagination::paginer($commandes->filtrerQB($statut ?: null, $fournisseur, $recherche ?: null), $this->entierPositif($request->query->get('page')), 15),
            'compteurs' => $commandes->compterParStatut(),
            'fournisseurs' => $fournisseurs->findBy([], ['nomEntreprise' => 'ASC']),
            'filtres' => ['statut' => $statut, 'fournisseur' => $fournisseur?->getId(), 'q' => $recherche],
        ]);
    }

    #[Route('/nouvelle', name: 'app_commande_new', methods: ['GET', 'POST'])]
    public function nouvelle(Request $request, FournisseurRepository $fournisseurs): Response
    {
        $commande = new Commande();
        if ($request->isMethod('GET')) {
            if ($request->query->get('fournisseur')) {
                $commande->setFournisseur($fournisseurs->findOneBy(['id' => $this->entierPositif($request->query->get('fournisseur'), 0), 'actif' => true]));
            }
            $commande->addLigne(new LigneCommande());
        }

        $form = $this->createForm(CommandeType::class, $commande);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->service->creer($commande, $this->getUtilisateur());
                $this->addFlash('success', sprintf('Commande %s envoyée à %s.', $commande->getReference(), $commande->getFournisseur()->getNomEntreprise()));

                return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
            } catch (OperationRefuseeException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('commande/nouvelle.html.twig', ['form' => $form],
            new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/{id}', name: 'app_commande_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function afficher(Commande $commande): Response
    {
        $paiement = (new Paiement())->setMontant(number_format($commande->getResteAPayer(), 2, '.', ''));

        return $this->render('commande/afficher.html.twig', [
            'commande' => $commande,
            'form_paiement' => $this->createForm(PaiementType::class, $paiement, [
                'action' => $this->generateUrl('app_commande_paiement', ['id' => $commande->getId()]),
            ]),
        ]);
    }

    #[Route('/{id}/annuler', name: 'app_commande_annuler', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function annuler(Request $request, Commande $commande): Response
    {
        $this->verifierCsrf($request, 'annuler-commande-'.$commande->getId());
        try {
            $motif = mb_substr(trim((string) $request->request->get('motif', '')), 0, 255);
            $this->service->annuler($commande, $this->getUtilisateur(), $motif ?: null);
            $this->addFlash('success', sprintf('La commande %s a été annulée.', $commande->getReference()));
        } catch (OperationRefuseeException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
    }

    #[Route('/{id}/receptionner', name: 'app_commande_receptionner', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function receptionner(Request $request, Commande $commande): Response
    {
        $this->verifierCsrf($request, 'receptionner-commande-'.$commande->getId());
        try {
            $facture = $this->service->receptionner($commande, $this->getUtilisateur());
            $this->addFlash('success', sprintf('Commande %s réceptionnée : %d article(s) ajouté(s) au stock. Facture %s générée.', $commande->getReference(), $commande->getNombreArticles(), $facture->getNumeroFacture()));
        } catch (OperationRefuseeException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
    }

    #[Route('/{id}/paiement', name: 'app_commande_paiement', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function paiement(Request $request, Commande $commande): Response
    {
        $paiement = new Paiement();
        $form = $this->createForm(PaiementType::class, $paiement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->service->enregistrerPaiement($commande, $paiement);
                $this->addFlash('success', 'Le paiement a été enregistré.');
            } catch (OperationRefuseeException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        } else {
            foreach ($form->getErrors(true) as $erreur) {
                $this->addFlash('danger', $erreur->getMessage());
            }
        }

        return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
    }
}

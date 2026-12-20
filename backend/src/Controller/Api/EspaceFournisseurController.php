<?php

namespace App\Controller\Api;

use App\Entity\Commande;
use App\Entity\Fournisseur;
use App\Form\ExpeditionType;
use App\Form\FournisseurType;
use App\Pagination\Pagination;
use App\Repository\CommandeRepository;
use App\Repository\FactureRepository;
use App\Repository\PaiementRepository;
use App\Service\CommandeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Espace fournisseur (section 3) : commandes reçues, préparation, expédition, factures, paiements et profil.
 * Un fournisseur ne voit que ses propres données (une commande d'un autre fournisseur renvoie 404).
 */
#[Route('/api/espace-fournisseur')]
#[IsGranted('ROLE_FOURNISSEUR')]
class EspaceFournisseurController extends AbstractApiController
{
    public function __construct(
        private readonly CommandeService $service,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('', name: 'api_espace_fournisseur', methods: ['GET'])]
    public function tableauDeBord(CommandeRepository $commandes, FactureRepository $factures, PaiementRepository $paiements): JsonResponse
    {
        $fournisseur = $this->getFournisseur();

        return $this->json([
            'fournisseur' => $this->normaliseur()->fournisseur($fournisseur),
            'compteurs' => $commandes->compterParStatut($fournisseur),
            'dernieresCommandes' => array_map($this->normaliseur()->commande(...), $commandes->filtrerQB(null, $fournisseur)->setMaxResults(6)->getQuery()->getResult()),
            'totalImpaye' => round($factures->totalImpaye($fournisseur), 2),
            'totalPaye' => round($paiements->totalPour($fournisseur), 2),
        ]);
    }

    #[Route('/commandes', name: 'api_espace_fournisseur_commandes', methods: ['GET'])]
    public function commandes(Request $request, CommandeRepository $commandes): JsonResponse
    {
        $statut = array_key_exists((string) $request->query->get('statut'), Commande::STATUTS) ? (string) $request->query->get('statut') : null;
        $pagination = Pagination::paginer($commandes->filtrerQB($statut, $this->getFournisseur()), $this->entierPositif($request->query->get('page')), 15);

        return $this->json($this->normaliseur()->pagination($pagination, $this->normaliseur()->commande(...)) + [
            'compteurs' => $commandes->compterParStatut($this->getFournisseur()),
        ]);
    }

    #[Route('/commandes/{id}', name: 'api_espace_fournisseur_commande', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function commande(Commande $commande): JsonResponse
    {
        $this->verifierProprietaire($commande);

        return $this->json(['commande' => $this->normaliseur()->commandeDetail($commande)]);
    }

    #[Route('/commandes/{id}/confirmer', name: 'api_espace_fournisseur_confirmer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function confirmer(Commande $commande): JsonResponse
    {
        $this->verifierProprietaire($commande);
        $this->service->confirmer($commande);

        return $this->reponseCommande($commande, 'Commande confirmée. TechnoPlus a été informé.');
    }

    #[Route('/commandes/{id}/preparer', name: 'api_espace_fournisseur_preparer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function preparer(Commande $commande): JsonResponse
    {
        $this->verifierProprietaire($commande);
        $this->service->preparer($commande);

        return $this->reponseCommande($commande, 'La commande est maintenant en préparation.');
    }

    #[Route('/commandes/{id}/refuser', name: 'api_espace_fournisseur_refuser', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function refuser(Request $request, Commande $commande): JsonResponse
    {
        $this->verifierProprietaire($commande);
        $this->service->refuser($commande, $this->texte($this->donnees($request)['motif'] ?? null));

        return $this->reponseCommande($commande, 'La commande a été refusée.');
    }

    /** Corps attendu : {"datePrevue": "2026-12-24", "commentaire": "…"}. */
    #[Route('/commandes/{id}/expedier', name: 'api_espace_fournisseur_expedier', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function expedier(Request $request, Commande $commande): JsonResponse
    {
        $this->verifierProprietaire($commande);
        $formulaire = $this->soumettre(ExpeditionType::class, null, $this->donnees($request));
        if (!$formulaire->isValid()) {
            return $this->erreursFormulaire($formulaire);
        }
        $this->service->expedier($commande, $formulaire->get('datePrevue')->getData(), $formulaire->get('commentaire')->getData());

        return $this->reponseCommande($commande, 'Expédition confirmée. TechnoPlus a été informé de la date de livraison prévue.');
    }

    #[Route('/factures', name: 'api_espace_fournisseur_factures', methods: ['GET'])]
    public function factures(FactureRepository $factures): JsonResponse
    {
        return $this->json([
            'elements' => array_map($this->normaliseur()->facture(...), $factures->findPourFournisseur($this->getFournisseur())),
            'totalImpaye' => round($factures->totalImpaye($this->getFournisseur()), 2),
        ]);
    }

    #[Route('/paiements', name: 'api_espace_fournisseur_paiements', methods: ['GET'])]
    public function paiements(PaiementRepository $paiements): JsonResponse
    {
        return $this->json([
            'elements' => array_map($this->normaliseur()->paiement(...), $paiements->findPourFournisseur($this->getFournisseur())),
            'totalPaye' => round($paiements->totalPour($this->getFournisseur()), 2),
        ]);
    }

    #[Route('/profil', name: 'api_espace_fournisseur_profil', methods: ['GET'])]
    public function profil(): JsonResponse
    {
        return $this->json(['fournisseur' => $this->normaliseur()->fournisseur($this->getFournisseur())]);
    }

    /** Le nom de l'entreprise n'est pas modifiable par le fournisseur. */
    #[Route('/profil', name: 'api_espace_fournisseur_profil_modifier', methods: ['PUT'])]
    public function modifierProfil(Request $request): JsonResponse
    {
        $fournisseur = $this->getFournisseur();
        $formulaire = $this->soumettre(FournisseurType::class, $fournisseur, $this->donnees($request), ['espace_fournisseur' => true]);
        if (!$formulaire->isValid()) {
            $this->em->refresh($fournisseur);

            return $this->erreursFormulaire($formulaire);
        }
        $this->em->flush();

        return $this->succes('Vos coordonnées ont été mises à jour.', ['fournisseur' => $this->normaliseur()->fournisseur($fournisseur)]);
    }

    private function reponseCommande(Commande $commande, string $message): JsonResponse
    {
        return $this->succes($message, ['commande' => $this->normaliseur()->commandeDetail($commande)]);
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

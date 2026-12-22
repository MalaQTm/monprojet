<?php

namespace App\Controller\Api;

use App\Entity\Commande;
use App\Entity\Paiement;
use App\Entity\Utilisateur;
use App\Form\CommandeType;
use App\Form\PaiementType;
use App\Pagination\Pagination;
use App\Repository\CommandeRepository;
use App\Repository\FournisseurRepository;
use App\Service\CommandeService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Commandes fournisseurs côté TechnoPlus : création, suivi, annulation, réception et paiements.
 */
#[Route('/api/commandes')]
#[IsGranted('ROLE_GESTIONNAIRE')]
class CommandeController extends AbstractApiController
{
    public function __construct(private readonly CommandeService $service)
    {
    }

    #[Route('', name: 'api_commande_liste', methods: ['GET'])]
    public function liste(Request $request, CommandeRepository $commandes, FournisseurRepository $fournisseurs): JsonResponse
    {
        $q = $request->query;
        $statut = array_key_exists((string) $q->get('statut'), Commande::STATUTS) ? (string) $q->get('statut') : null;
        $fournisseur = $q->get('fournisseur') ? $fournisseurs->find($this->entierPositif($q->get('fournisseur'), 0)) : null;

        $pagination = Pagination::paginer(
            $commandes->filtrerQB($statut, $fournisseur, $this->texte($q->get('q'), 50)),
            $this->entierPositif($q->get('page')),
            15,
        );

        return $this->json($this->normaliseur()->pagination($pagination, $this->normaliseur()->commande(...)) + [
            'compteurs' => $commandes->compterParStatut(),
        ]);
    }

    /**
     * Corps attendu : {"fournisseur": 3, "commentaire": "…", "lignes": [{"produit": 12, "quantite": 5, "prixUnitaire": "120.00"}]}
     */
    #[Route('', name: 'api_commande_creer', methods: ['POST'])]
    public function creer(Request $request): JsonResponse
    {
        $commande = new Commande();
        $formulaire = $this->soumettre(CommandeType::class, $commande, $this->donnees($request));
        if (!$formulaire->isValid()) {
            return $this->erreursFormulaire($formulaire);
        }
        $comptesNotifies = $this->service->creer($commande, $this->getUtilisateur());
        $fournisseur = $commande->getFournisseur()->getNomEntreprise();
        $texte = $comptesNotifies > 0
            ? sprintf('Commande %s envoyée à %s : le fournisseur a reçu une notification dans son espace.', $commande->getReference(), $fournisseur)
            : sprintf('Commande %s enregistrée, mais %s n’a pas de compte actif dans l’espace fournisseur : il ne verra pas cette commande. Créez-lui un compte dans Utilisateurs.', $commande->getReference(), $fournisseur);

        return $this->succes($texte, [
            'commande' => $this->normaliseur()->commandeDetail($commande),
            'fournisseurNotifie' => $comptesNotifies > 0,
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_commande_afficher', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function afficher(Commande $commande): JsonResponse
    {
        return $this->json(['commande' => $this->normaliseur()->commandeDetail($commande)]);
    }

    #[Route('/{id}/annuler', name: 'api_commande_annuler', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function annuler(Request $request, Commande $commande): JsonResponse
    {
        $this->service->annuler($commande, $this->getUtilisateur(), $this->texte($this->donnees($request)['motif'] ?? null));

        return $this->succes(sprintf('La commande %s a été annulée.', $commande->getReference()), [
            'commande' => $this->normaliseur()->commandeDetail($commande),
        ]);
    }

    /** Réception : entrées de stock automatiques et génération de la facture. */
    #[Route('/{id}/receptionner', name: 'api_commande_receptionner', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function receptionner(Commande $commande): JsonResponse
    {
        $facture = $this->service->receptionner($commande, $this->getUtilisateur());

        return $this->succes(sprintf(
            'Commande %s réceptionnée : %d article(s) ajouté(s) au stock. Facture %s générée.',
            $commande->getReference(),
            $commande->getNombreArticles(),
            $facture->getNumeroFacture(),
        ), ['commande' => $this->normaliseur()->commandeDetail($commande)]);
    }

    #[Route('/{id}/paiements', name: 'api_commande_paiement', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function paiement(Request $request, Commande $commande): JsonResponse
    {
        $paiement = new Paiement();
        $formulaire = $this->soumettre(PaiementType::class, $paiement, $this->donnees($request));
        if (!$formulaire->isValid()) {
            return $this->erreursFormulaire($formulaire);
        }
        $avertissement = $this->service->enregistrerPaiement($commande, $paiement);

        return $this->succes($avertissement ?? 'Le paiement a été enregistré. Le fournisseur en a confirmé la réception par e-mail à l’administrateur.', [
            'commande' => $this->normaliseur()->commandeDetail($commande),
            'emailEnvoye' => $avertissement === null,
        ], Response::HTTP_CREATED);
    }

    /**
     * L'administrateur envoie un e-mail au fournisseur (copie à l'administrateur).
     * Corps JSON facultatif : { "message": "…" } (10 à 2000 caractères) ; sans message, un texte standard est envoyé.
     */
    #[Route('/{id}/relancer', name: 'api_commande_relancer', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[Route('/{id}/relance-fournisseur', name: 'api_commande_relance_fournisseur', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function relancer(Request $request, Commande $commande): JsonResponse
    {
        $texte = trim((string) ($this->donnees($request)['message'] ?? ''));
        if ($texte !== '' && (mb_strlen($texte) < 10 || mb_strlen($texte) > 2000)) {
            return $this->refus('Le message doit contenir entre 10 et 2000 caractères.');
        }

        $avertissement = $this->service->relancerFournisseur($commande, $this->getUser() instanceof Utilisateur ? $this->getUser() : null, $texte !== '' ? $texte : null);
        $nom = $commande->getFournisseur()?->getNomEntreprise() ?? 'le fournisseur';

        return $this->succes(
            $avertissement === null
                ? sprintf('Message envoyé à %s par e-mail (copie à l’administrateur) et enregistré dans ses notifications.', $nom)
                : sprintf('Message enregistré : %s le verra dans ses notifications. %s', $nom, $avertissement),
            ['emailEnvoye' => $avertissement === null],
        );
    }
}

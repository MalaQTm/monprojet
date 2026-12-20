<?php

namespace App\Controller\Api;

use App\Entity\Fournisseur;
use App\Form\FournisseurType;
use App\Pagination\Pagination;
use App\Repository\FournisseurRepository;
use App\Repository\PaiementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Gestion des fournisseurs — CRUD (4.4).
 */
#[Route('/api/fournisseurs')]
#[IsGranted('ROLE_GESTIONNAIRE')]
class FournisseurController extends AbstractApiController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'api_fournisseur_liste', methods: ['GET'])]
    public function liste(Request $request, FournisseurRepository $fournisseurs): JsonResponse
    {
        $q = $request->query;
        $pagination = Pagination::paginer(
            $fournisseurs->rechercherQB($this->texte($q->get('q'), 100), (string) $q->get('statut', 'actif')),
            $this->entierPositif($q->get('page')),
            12,
        );

        return $this->json($this->normaliseur()->pagination($pagination, fn (Fournisseur $f) => $this->normaliseur()->fournisseur($f) + [
            'nbProduits' => $f->getProduits()->count(),
            'nbCommandes' => $f->getCommandes()->count(),
        ]));
    }

    #[Route('', name: 'api_fournisseur_creer', methods: ['POST'])]
    public function creer(Request $request): JsonResponse
    {
        $fournisseur = new Fournisseur();
        $formulaire = $this->soumettre(FournisseurType::class, $fournisseur, $this->donnees($request));
        if (!$formulaire->isValid()) {
            return $this->erreursFormulaire($formulaire);
        }
        $this->em->persist($fournisseur);
        $this->em->flush();

        return $this->succes(sprintf('Le fournisseur « %s » a été ajouté.', $fournisseur->getNomEntreprise()), [
            'fournisseur' => $this->normaliseur()->fournisseur($fournisseur),
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_fournisseur_afficher', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function afficher(Fournisseur $fournisseur, PaiementRepository $paiements): JsonResponse
    {
        $n = $this->normaliseur();
        $commandes = $fournisseur->getCommandes()->toArray();
        usort($commandes, static fn ($a, $b) => $b->getDateCommande() <=> $a->getDateCommande());

        return $this->json([
            'fournisseur' => $n->fournisseur($fournisseur),
            'totalPaye' => round($paiements->totalPour($fournisseur), 2),
            'produits' => array_map($n->produit(...), $fournisseur->getProduits()->toArray()),
            'commandes' => array_map($n->commande(...), array_slice($commandes, 0, 10)),
            'comptes' => array_map(static fn ($u) => ['id' => $u->getId(), 'nom' => $u->getNom(), 'email' => $u->getEmail(), 'actif' => $u->isActif()], $fournisseur->getComptes()->toArray()),
        ]);
    }

    #[Route('/{id}', name: 'api_fournisseur_modifier', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function modifier(Request $request, Fournisseur $fournisseur): JsonResponse
    {
        $formulaire = $this->soumettre(FournisseurType::class, $fournisseur, $this->donnees($request));
        if (!$formulaire->isValid()) {
            $this->em->refresh($fournisseur);

            return $this->erreursFormulaire($formulaire);
        }
        $this->em->flush();

        return $this->succes('Les coordonnées du fournisseur ont été mises à jour.', [
            'fournisseur' => $this->normaliseur()->fournisseur($fournisseur),
        ]);
    }

    /** Un fournisseur utilisé dans une opération est désactivé pour préserver l'historique. */
    #[Route('/{id}', name: 'api_fournisseur_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimer(Fournisseur $fournisseur, FournisseurRepository $fournisseurs): JsonResponse
    {
        if ($fournisseurs->estUtilise($fournisseur)) {
            $fournisseur->setActif(false);
            $this->em->flush();

            return $this->succes(
                sprintf('« %s » est lié à des produits, mouvements ou commandes : il a été désactivé afin de préserver l\'historique.', $fournisseur->getNomEntreprise()),
                ['resultat' => 'desactive'],
            );
        }

        $nom = $fournisseur->getNomEntreprise();
        $this->em->remove($fournisseur);
        $this->em->flush();

        return $this->succes(sprintf('Le fournisseur « %s » a été supprimé.', $nom), ['resultat' => 'supprime']);
    }

    #[Route('/{id}/statut', name: 'api_fournisseur_statut', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function basculerStatut(Fournisseur $fournisseur): JsonResponse
    {
        $fournisseur->setActif(!$fournisseur->isActif());
        $this->em->flush();

        return $this->succes(
            sprintf('Le fournisseur « %s » a été %s.', $fournisseur->getNomEntreprise(), $fournisseur->isActif() ? 'réactivé' : 'désactivé'),
            ['fournisseur' => $this->normaliseur()->fournisseur($fournisseur)],
        );
    }
}

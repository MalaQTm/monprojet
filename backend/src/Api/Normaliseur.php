<?php

namespace App\Api;

use App\Entity\Categorie;
use App\Entity\Commande;
use App\Entity\Facture;
use App\Entity\Fournisseur;
use App\Entity\HistoriqueExport;
use App\Entity\LigneCommande;
use App\Entity\Livraison;
use App\Entity\Mouvement;
use App\Entity\Notification;
use App\Entity\Paiement;
use App\Entity\Produit;
use App\Entity\Utilisateur;
use App\Pagination\Pagination;
use App\Service\RapportExcelService;

/**
 * Conversion explicite des entités en tableaux JSON pour le frontend.
 * Seuls les champs listés ici sont exposés (jamais le hachage du mot de passe, par exemple).
 */
class Normaliseur
{
    public static function date(?\DateTimeInterface $date): ?string
    {
        return $date?->format('Y-m-d');
    }

    public static function dateHeure(?\DateTimeInterface $date): ?string
    {
        return $date?->format(\DATE_ATOM);
    }

    public static function montant(string|float|int|null $valeur): float
    {
        return round((float) $valeur, 2);
    }

    /**
     * @param callable(mixed): array<string, mixed> $transformer
     *
     * @return array{elements: array<int, mixed>, pagination: array<string, int>}
     */
    public function pagination(Pagination $pagination, callable $transformer): array
    {
        return [
            'elements' => array_map($transformer, $pagination->elements),
            'pagination' => [
                'page' => $pagination->page,
                'pages' => $pagination->getPages(),
                'total' => $pagination->total,
                'parPage' => $pagination->parPage,
                'debut' => $pagination->getDebut(),
                'fin' => $pagination->getFin(),
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function utilisateur(Utilisateur $u): array
    {
        return [
            'id' => $u->getId(),
            'nom' => $u->getNom(),
            'email' => $u->getEmail(),
            'role' => $u->getRole(),
            'roleLibelle' => $u->getRoleLibelle(),
            'initiales' => $u->getInitiales(),
            'actif' => $u->isActif(),
            'fournisseur' => $this->fournisseurResume($u->getFournisseur()),
            'dateCreation' => self::dateHeure($u->getDateCreation()),
            'derniereConnexion' => self::dateHeure($u->getDerniereConnexion()),
        ];
    }

    /** @return array{id: int|null, nom: string|null}|null */
    public function utilisateurResume(?Utilisateur $u): ?array
    {
        return $u === null ? null : ['id' => $u->getId(), 'nom' => $u->getNom()];
    }

    /** @return array<string, mixed> */
    public function categorie(Categorie $c, ?int $nbProduits = null, ?int $quantiteTotale = null): array
    {
        $donnees = ['id' => $c->getId(), 'nom' => $c->getNom(), 'description' => $c->getDescription()];
        if ($nbProduits !== null) {
            $donnees['nbProduits'] = $nbProduits;
            $donnees['quantiteTotale'] = $quantiteTotale ?? 0;
        }

        return $donnees;
    }

    /** @return array<string, mixed> */
    public function fournisseur(Fournisseur $f): array
    {
        return [
            'id' => $f->getId(),
            'nomEntreprise' => $f->getNomEntreprise(),
            'nomContact' => $f->getNomContact(),
            'telephone' => $f->getTelephone(),
            'email' => $f->getEmail(),
            'adresse' => $f->getAdresse(),
            'actif' => $f->isActif(),
            'dateCreation' => self::dateHeure($f->getDateCreation()),
        ];
    }

    /** @return array{id: int|null, nomEntreprise: string|null, actif: bool}|null */
    public function fournisseurResume(?Fournisseur $f): ?array
    {
        return $f === null ? null : ['id' => $f->getId(), 'nomEntreprise' => $f->getNomEntreprise(), 'actif' => $f->isActif()];
    }

    /** @return array<string, mixed> */
    public function produit(Produit $p): array
    {
        return [
            'id' => $p->getId(),
            'reference' => $p->getReference(),
            'nom' => $p->getNom(),
            'description' => $p->getDescription(),
            'prixAchat' => self::montant($p->getPrixAchat()),
            'prixVente' => self::montant($p->getPrixVente()),
            'quantite' => $p->getQuantite(),
            'seuilAlerte' => $p->getSeuilAlerte(),
            'actif' => $p->isActif(),
            'enAlerte' => $p->isEnAlerte(),
            'enRupture' => $p->isEnRupture(),
            'valeurStock' => self::montant($p->getValeurStock()),
            'marge' => self::montant($p->getMarge()),
            'categorie' => $p->getCategorie() ? ['id' => $p->getCategorie()->getId(), 'nom' => $p->getCategorie()->getNom()] : null,
            'fournisseur' => $this->fournisseurResume($p->getFournisseur()),
            'dateCreation' => self::dateHeure($p->getDateCreation()),
            'dateModification' => self::dateHeure($p->getDateModification()),
        ];
    }

    /** @return array{id: int|null, reference: string|null, nom: string|null} */
    public function produitResume(Produit $p): array
    {
        return ['id' => $p->getId(), 'reference' => $p->getReference(), 'nom' => $p->getNom()];
    }

    /** @return array<string, mixed> */
    public function mouvement(Mouvement $m): array
    {
        return [
            'id' => $m->getId(),
            'type' => $m->getType(),
            'typeLibelle' => $m->getTypeLibelle(),
            'entree' => $m->isEntree(),
            'quantite' => $m->getQuantite(),
            'stockAvant' => $m->getStockAvant(),
            'stockApres' => $m->getStockApres(),
            'dateMouvement' => self::dateHeure($m->getDateMouvement()),
            'dateEnregistrement' => self::dateHeure($m->getDateEnregistrement()),
            'motif' => $m->getMotif(),
            'commentaire' => $m->getCommentaire(),
            'produit' => $this->produitResume($m->getProduit()),
            'utilisateur' => $this->utilisateurResume($m->getUtilisateur()),
            'fournisseur' => $this->fournisseurResume($m->getFournisseur()),
            'commande' => $m->getCommande() ? ['id' => $m->getCommande()->getId(), 'reference' => $m->getCommande()->getReference()] : null,
        ];
    }

    /** @return array<string, mixed> */
    public function commande(Commande $c): array
    {
        return [
            'id' => $c->getId(),
            'reference' => $c->getReference(),
            'dateCommande' => self::dateHeure($c->getDateCommande()),
            'montantTotal' => self::montant($c->getMontantTotal()),
            'statut' => $c->getStatut(),
            'statutLibelle' => $c->getStatutLibelle(),
            'statutCouleur' => $c->getStatutCouleur(),
            'commentaire' => $c->getCommentaire(),
            'nombreArticles' => $c->getNombreArticles(),
            'nombreLignes' => $c->getLignes()->count(),
            'fournisseur' => $this->fournisseurResume($c->getFournisseur()),
            'utilisateur' => $this->utilisateurResume($c->getUtilisateur()),
            'montantPaye' => self::montant($c->getMontantPaye()),
            'resteAPayer' => self::montant($c->getResteAPayer()),
            'datePrevue' => self::date($c->getLivraison()?->getDatePrevue()),
            'actions' => [
                'modifiableParFournisseur' => $c->isModifiableParFournisseur(),
                'annulable' => $c->isAnnulable(),
                'receptionnable' => $c->isReceptionnable(),
                'cloturee' => $c->isCloturee(),
                'enRetard' => $c->isEnRetard(),
                'relancable' => !$c->isCloturee(),
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function commandeDetail(Commande $c): array
    {
        $donnees = $this->commande($c);
        $donnees['fournisseur'] = $c->getFournisseur() ? $this->fournisseur($c->getFournisseur()) : null;

        return $donnees + [
            'tauxTva' => Facture::TAUX_TVA,
            'lignes' => array_map($this->ligneCommande(...), $c->getLignes()->toArray()),
            'livraison' => $this->livraison($c->getLivraison()),
            'facture' => $c->getFacture() ? $this->facture($c->getFacture()) : null,
            'paiements' => array_map($this->paiement(...), $c->getPaiements()->toArray()),
        ];
    }

    /** @return array<string, mixed> */
    public function ligneCommande(LigneCommande $l): array
    {
        return [
            'id' => $l->getId(),
            'produit' => $this->produitResume($l->getProduit()),
            'quantite' => $l->getQuantite(),
            'prixUnitaire' => self::montant($l->getPrixUnitaire()),
            'sousTotal' => self::montant($l->getSousTotal()),
        ];
    }

    /** @return array<string, mixed>|null */
    public function livraison(?Livraison $l): ?array
    {
        if ($l === null) {
            return null;
        }

        return [
            'statut' => $l->getStatut(),
            'statutLibelle' => $l->getStatutLibelle(),
            'datePrevue' => self::date($l->getDatePrevue()),
            'dateLivraison' => self::dateHeure($l->getDateLivraison()),
            'commentaire' => $l->getCommentaire(),
        ];
    }

    /** @return array<string, mixed> */
    public function facture(Facture $f): array
    {
        return [
            'id' => $f->getId(),
            'numeroFacture' => $f->getNumeroFacture(),
            'dateFacture' => self::dateHeure($f->getDateFacture()),
            'montantHt' => self::montant($f->getMontantHt()),
            'tva' => self::montant($f->getTva()),
            'montantTtc' => self::montant($f->getMontantTtc()),
            'statut' => $f->getStatut(),
            'statutLibelle' => $f->getStatutLibelle(),
            'statutCouleur' => $f->getStatutCouleur(),
            'commande' => $f->getCommande() ? [
                'id' => $f->getCommande()->getId(),
                'reference' => $f->getCommande()->getReference(),
                'montantPaye' => self::montant($f->getCommande()->getMontantPaye()),
                'resteAPayer' => self::montant($f->getCommande()->getResteAPayer()),
            ] : null,
        ];
    }

    /** @return array<string, mixed> */
    public function paiement(Paiement $p): array
    {
        return [
            'id' => $p->getId(),
            'montant' => self::montant($p->getMontant()),
            'datePaiement' => self::date($p->getDatePaiement()),
            'modePaiement' => $p->getModePaiement(),
            'modeLibelle' => $p->getModeLibelle(),
            'statut' => $p->getStatut(),
            'statutLibelle' => $p->getStatutLibelle(),
            'referenceOperation' => $p->getReferenceOperation(),
            'commande' => $p->getCommande() ? ['id' => $p->getCommande()->getId(), 'reference' => $p->getCommande()->getReference()] : null,
            'fournisseur' => $this->fournisseurResume($p->getFournisseur()),
        ];
    }

    /** @return array<string, mixed> */
    public function notification(Notification $n): array
    {
        return [
            'id' => $n->getId(),
            'titre' => $n->getTitre(),
            'message' => $n->getMessage(),
            'type' => $n->getType(),
            'icone' => $n->getIcone(),
            'lien' => $n->getLien(),
            'dateCreation' => self::dateHeure($n->getDateCreation()),
            'lue' => $n->isLue(),
        ];
    }

    /** @return array<string, mixed> */
    public function export(HistoriqueExport $e): array
    {
        return [
            'id' => $e->getId(),
            'nomFichier' => $e->getNomFichier(),
            'format' => $e->getFormat(),
            'typeRapport' => $e->getTypeRapport(),
            'typeLibelle' => RapportExcelService::TYPES[$e->getTypeRapport()] ?? $e->getTypeRapport(),
            'dateDebut' => self::date($e->getDateDebut()),
            'dateFin' => self::date($e->getDateFin()),
            'nombreLignes' => $e->getNombreLignes(),
            'dateExport' => self::dateHeure($e->getDateExport()),
            'utilisateur' => $this->utilisateurResume($e->getUtilisateur()),
        ];
    }
}

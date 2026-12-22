/*
 * TechnoPlus — point d'entrée du frontend.
 * Déclare les pages, vérifie la session et le rôle avant chaque affichage.
 */
import { quandNonConnecte } from './api.js';
import { afficherErreurPage, afficherStructure, rafraichirCompteurs, surveillerNotifications } from './layout.js';
import { adresseCourante, demarrerRouteur, naviguer, route, trouver } from './routeur.js';
import { session } from './session.js';
import { chargement, message, messageErreur } from './ui.js';
import { $ } from './outils.js';

import {
    cheminConnexionPourPage, cheminConnexionPourRole, espacePourChemin, memoriserDestination, pageConnexion,
} from './pages/connexion.js';
import { pageAccueil, quitterAccueil } from './pages/accueil.js';
import { pageAlertes, pageTableauDeBord } from './pages/tableau-de-bord.js';
import { pageFormulaireProduit, pageProduit, pageProduits } from './pages/produits.js';
import { pageCategories, pageFormulaireCategorie } from './pages/categories.js';
import { pageFormulaireFournisseur, pageFournisseur, pageFournisseurs } from './pages/fournisseurs.js';
import { pageHistorique, pageMouvement } from './pages/mouvements.js';
import { pageCommande, pageCommandes, pageNouvelleCommande } from './pages/commandes.js';
import { pageRapports } from './pages/rapports.js';
import { pageFormulaireUtilisateur, pageUtilisateurs } from './pages/utilisateurs.js';
import { pageNotifications, pageProfil } from './pages/profil.js';
import {
    pageCommandeFournisseur, pageCommandesFournisseur, pageEspaceFournisseur, pageFacturesFournisseur, pagePaiementsFournisseur, pageProfilFournisseur,
} from './pages/espace-fournisseur.js';

const G = 'ROLE_GESTIONNAIRE';

route('/tableau-de-bord', pageTableauDeBord, G);
route('/alertes', pageAlertes, G);
route('/produits', pageProduits, G);
route('/produits/nouveau', pageFormulaireProduit, G);
route('/produits/:id', pageProduit, G);
route('/produits/:id/modifier', pageFormulaireProduit, G);
route('/categories', pageCategories, G);
route('/categories/nouvelle', pageFormulaireCategorie, G);
route('/categories/:id/modifier', pageFormulaireCategorie, G);
route('/fournisseurs', pageFournisseurs, G);
route('/fournisseurs/nouveau', pageFormulaireFournisseur, G);
route('/fournisseurs/:id', pageFournisseur, G);
route('/fournisseurs/:id/modifier', pageFormulaireFournisseur, G);
route('/mouvements', pageHistorique, G);
route('/mouvements/entree', (ctx) => pageMouvement('entree', ctx), G);
route('/mouvements/sortie', (ctx) => pageMouvement('sortie', ctx), G);
route('/commandes', pageCommandes, G);
route('/commandes/nouvelle', pageNouvelleCommande, G);
route('/commandes/:id', pageCommande, G);
route('/rapports', pageRapports, G);
route('/utilisateurs', pageUtilisateurs, 'ROLE_ADMIN');
route('/utilisateurs/nouveau', pageFormulaireUtilisateur, 'ROLE_ADMIN');
route('/utilisateurs/:id/modifier', pageFormulaireUtilisateur, 'ROLE_ADMIN');
route('/profil', pageProfil);
route('/notifications', pageNotifications);
route('/espace-fournisseur', pageEspaceFournisseur, 'ROLE_FOURNISSEUR');
route('/espace-fournisseur/commandes', pageCommandesFournisseur, 'ROLE_FOURNISSEUR');
route('/espace-fournisseur/commandes/:id', pageCommandeFournisseur, 'ROLE_FOURNISSEUR');
route('/espace-fournisseur/factures', pageFacturesFournisseur, 'ROLE_FOURNISSEUR');
route('/espace-fournisseur/paiements', pagePaiementsFournisseur, 'ROLE_FOURNISSEUR');
route('/espace-fournisseur/profil', pageProfilFournisseur, 'ROLE_FOURNISSEUR');

// Session expirée ou fermée côté serveur pendant l'utilisation.
quandNonConnecte((erreur) => {
    if (!session.estConnecte()) return;
    const role = session.utilisateur?.role;
    session.vider();
    message(erreur.message, 'warning');
    const { chemin, query } = adresseCourante();
    memoriserDestination(chemin, query);
    naviguer(cheminConnexionPourRole(role));
});

let numeroAffichage = 0;
let premierAffichage = true;

async function afficher() {
    const numero = ++numeroAffichage;
    const { chemin, query } = adresseCourante();

    // Page d'accueil publique : toujours sur #/accueil, et sur la racine pour un visiteur.
    if (chemin === '/accueil' || (chemin === '/' && !session.estConnecte())) {
        if (premierAffichage) {
            premierAffichage = false;
            await session.charger().catch(() => false);
        }
        if (chemin === '/' && session.estConnecte()) {
            naviguer(session.accueil);
            return;
        }
        pageAccueil();
        return;
    }
    quitterAccueil();

    // Pages de connexion : choix (#/connexion), gestionnaire, fournisseur, administrateur (#/admin).
    const espace = espacePourChemin(chemin);
    if (espace !== undefined) {
        // Déjà connecté (cookie de session valide) : directement vers l'accueil du rôle.
        let connecte = session.estConnecte();
        if (!connecte && premierAffichage) {
            connecte = await session.charger().catch(() => false);
        }
        premierAffichage = false;
        if (connecte) {
            naviguer(session.accueil);
            return;
        }
        pageConnexion(espace);
        return;
    }

    if (!session.estConnecte()) {
        let connecte = false;
        try {
            connecte = await session.charger();
        } catch (erreur) {
            $('#app').innerHTML = '';
            messageErreur(erreur);
            pageConnexion();
            return;
        }
        if (!connecte) {
            memoriserDestination(chemin, query);
            naviguer(cheminConnexionPourPage(chemin));
            return;
        }
    }
    const dejaCharge = premierAffichage;
    premierAffichage = false;

    if (chemin === '/') {
        naviguer(session.accueil);
        return;
    }

    afficherStructure(chemin);
    surveillerNotifications();
    const correspondance = trouver(chemin);
    if (!correspondance) {
        afficherErreurPage({ statut: 404, message: 'Cette page n\'existe pas.' });
        return;
    }
    if (!session.aLeRole(correspondance.role)) {
        afficherErreurPage({ statut: 403, message: 'Votre rôle ne permet pas d\'accéder à cette page.' });
        return;
    }

    const zone = $('#contenu');
    zone.innerHTML = String(chargement());
    try {
        await correspondance.page({ params: correspondance.params, query });
    } catch (erreur) {
        if (numero !== numeroAffichage || erreur?.statut === 401) return;
        afficherErreurPage(erreur);
        if (!erreur?.statut) console.error(erreur);
    }
    if (!dejaCharge && numero === numeroAffichage) {
        rafraichirCompteurs(chemin);
    }
}

demarrerRouteur(afficher);

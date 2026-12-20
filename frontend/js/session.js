/*
 * État de la session côté navigateur : utilisateur connecté, compteurs du menu, listes de référence.
 * Les droits sont TOUJOURS vérifiés par l'API ; ces informations servent seulement à adapter l'affichage.
 */
import { api } from './api.js';

const ROLES_SECURITE = {
    administrateur: ['ROLE_ADMIN', 'ROLE_GESTIONNAIRE', 'ROLE_USER'],
    gestionnaire: ['ROLE_GESTIONNAIRE', 'ROLE_USER'],
    fournisseur: ['ROLE_FOURNISSEUR', 'ROLE_USER'],
};

export const session = {
    utilisateur: null,
    accueil: '/connexion',
    compteurs: { notificationsNonLues: 0, alertes: 0 },
    notifications: [],
    referentiels: null,

    estConnecte() {
        return this.utilisateur !== null;
    },

    aLeRole(role) {
        return this.utilisateur !== null && (ROLES_SECURITE[this.utilisateur.role] || []).includes(role);
    },

    /** Recharge l'utilisateur et les compteurs ; renvoie false si personne n'est connecté. */
    async charger() {
        try {
            const donnees = await api.get('/moi');
            this.utilisateur = donnees.utilisateur;
            this.accueil = donnees.accueil;
            this.compteurs = donnees.compteurs;
            this.notifications = donnees.notifications;
            return true;
        } catch (erreur) {
            if (erreur.statut === 401) {
                this.vider();
                return false;
            }
            throw erreur;
        }
    },

    vider() {
        this.utilisateur = null;
        this.accueil = '/connexion';
        this.compteurs = { notificationsNonLues: 0, alertes: 0 };
        this.notifications = [];
        this.referentiels = null;
    },

    /** Listes de choix (catégories, fournisseurs, produits…), rechargées après chaque modification. */
    async chargerReferentiels(forcer = false) {
        if (!this.referentiels || forcer) {
            this.referentiels = await api.get('/referentiels');
        }
        return this.referentiels;
    },

    invaliderReferentiels() {
        this.referentiels = null;
    },
};

/*
 * Client de l'API REST du backend.
 * - Le cookie de session (HttpOnly) est envoyé automatiquement : credentials: 'include'.
 * - Toute requête qui modifie des données porte l'en-tête X-Requested-With exigé par l'API
 *   (protection contre les requêtes intersites).
 */
import { API_URL } from './config.js';

export class ErreurApi extends Error {
    constructor(statut, donnees) {
        super(donnees?.message || `Erreur ${statut}`);
        this.statut = statut;
        this.erreurs = donnees?.erreurs || {};
        this.code = donnees?.code || null;
    }
}

let gestionnaireNonConnecte = null;

/** Appelé lorsque l'API répond 401 (session expirée ou absente). */
export function quandNonConnecte(fonction) {
    gestionnaireNonConnecte = fonction;
}

function chaineRequete(parametres) {
    if (!parametres) return '';
    const p = new URLSearchParams();
    Object.entries(parametres).forEach(([cle, valeur]) => {
        if (valeur !== undefined && valeur !== null && valeur !== '') p.set(cle, valeur);
    });
    const texte = p.toString();
    return texte ? `?${texte}` : '';
}

async function requete(methode, chemin, corps, { fichier = false } = {}) {
    const options = { method: methode, credentials: 'include', headers: { Accept: 'application/json' } };
    if (methode !== 'GET') {
        options.headers['X-Requested-With'] = 'XMLHttpRequest';
    }
    if (corps !== undefined) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(corps);
    }

    let reponse;
    try {
        reponse = await fetch(API_URL + chemin, options);
    } catch {
        throw new ErreurApi(0, { message: 'Impossible de joindre l\'API. Vérifiez que le backend est démarré (' + API_URL + ').' });
    }

    if (fichier && reponse.ok) {
        return reponse;
    }

    const estJson = (reponse.headers.get('Content-Type') || '').includes('application/json');
    const donnees = estJson ? await reponse.json().catch(() => null) : null;

    if (reponse.ok && donnees === null && reponse.status !== 204) {
        throw new ErreurApi(0, { message: `Réponse inattendue : l'API n'a pas été trouvée à l'adresse ${API_URL}. Vérifiez js/config.js et que le backend est démarré.` });
    }

    if (!reponse.ok) {
        const erreur = new ErreurApi(reponse.status, donnees || { message: `Erreur ${reponse.status} du serveur.` });
        if (reponse.status === 401 && chemin !== '/connexion' && gestionnaireNonConnecte) {
            gestionnaireNonConnecte(erreur);
        }
        throw erreur;
    }

    return donnees;
}

export const api = {
    get: (chemin, parametres) => requete('GET', chemin + chaineRequete(parametres)),
    post: (chemin, corps = {}) => requete('POST', chemin, corps),
    put: (chemin, corps = {}) => requete('PUT', chemin, corps),
    supprimer: (chemin) => requete('DELETE', chemin),
    /** Requête POST renvoyant un fichier (export Excel). */
    fichier: (chemin, corps = {}) => requete('POST', chemin, corps, { fichier: true }),
};

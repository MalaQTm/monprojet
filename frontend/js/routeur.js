/*
 * Routeur à base d'ancre (#/produits/12?page=2) : aucune configuration serveur nécessaire.
 */

const routes = [];
let surChangement = null;

/** Déclare une route : motif « /produits/:id », page (fonction), rôle requis. */
export function route(motif, page, role = 'ROLE_USER') {
    const noms = [];
    const expression = new RegExp(`^${motif.replace(/\//g, '\\/').replace(/:(\w+)/g, (_, nom) => {
        noms.push(nom);
        return '(\\d+)';
    })}$`);
    routes.push({ motif, expression, noms, page, role });
}

/** Adresse courante découpée : chemin et paramètres de requête. */
export function adresseCourante() {
    const brut = window.location.hash.replace(/^#/, '') || '/';
    const [chemin, requete = ''] = brut.split('?');
    return { chemin: chemin || '/', query: Object.fromEntries(new URLSearchParams(requete)) };
}

export function trouver(chemin) {
    for (const r of routes) {
        const correspondance = chemin.match(r.expression);
        if (correspondance) {
            const params = {};
            r.noms.forEach((nom, i) => { params[nom] = Number(correspondance[i + 1]); });
            return { ...r, params };
        }
    }
    return null;
}

/** Construit une adresse « #/chemin?cle=valeur » en ignorant les valeurs vides. */
export function lien(chemin, query = {}) {
    const p = new URLSearchParams();
    Object.entries(query).forEach(([cle, valeur]) => {
        if (valeur !== undefined && valeur !== null && valeur !== '') p.set(cle, valeur);
    });
    const texte = p.toString();
    return `#${chemin}${texte ? `?${texte}` : ''}`;
}

export function naviguer(chemin, query = {}) {
    const cible = lien(chemin, query);
    if (window.location.hash === cible) {
        surChangement?.();
    } else {
        window.location.hash = cible;
    }
}

/** Recharge la page courante (après une action). */
export function recharger() {
    surChangement?.();
}

export function demarrerRouteur(fonction) {
    surChangement = fonction;
    window.addEventListener('hashchange', fonction);
    fonction();
}

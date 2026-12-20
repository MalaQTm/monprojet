/*
 * Outils d'affichage.
 *
 * Sécurité (XSS) : tout le HTML est construit avec le gabarit `html`, qui échappe
 * automatiquement chaque valeur insérée (noms de produits, commentaires…).
 * Seuls les fragments déjà produits par `html` sont insérés tels quels.
 */

class FragmentHtml {
    constructor(texte) {
        this.texte = texte;
    }

    toString() {
        return this.texte;
    }
}

const ENTITES = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;', '`': '&#96;' };

export function echapper(valeur) {
    return String(valeur).replace(/[&<>"'`]/g, (c) => ENTITES[c]);
}

function convertir(valeur) {
    if (valeur instanceof FragmentHtml) return valeur.texte;
    if (Array.isArray(valeur)) return valeur.map(convertir).join('');
    if (valeur === null || valeur === undefined || valeur === false) return '';
    return echapper(valeur);
}

/** Gabarit HTML sûr : html`<td>${produit.nom}</td>` */
export function html(chaines, ...valeurs) {
    let resultat = chaines[0];
    valeurs.forEach((valeur, i) => {
        resultat += convertir(valeur) + chaines[i + 1];
    });
    return new FragmentHtml(resultat);
}

export const $ = (selecteur, contexte = document) => contexte.querySelector(selecteur);
export const $$ = (selecteur, contexte = document) => Array.from(contexte.querySelectorAll(selecteur));

/* ---------- Formats (fr-FR, dirham) ---------- */
const formatMontant = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const formatEntier = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });

export const dh = (n) => `${formatMontant.format(Number(n) || 0)} DH`;
export const entier = (n) => formatEntier.format(Number(n) || 0);

const deuxChiffres = (n) => String(n).padStart(2, '0');

function enDate(valeur) {
    if (!valeur) return null;
    // Date seule (AAAA-MM-JJ) : interprétée en heure locale.
    const d = /^\d{4}-\d{2}-\d{2}$/.test(valeur) ? new Date(`${valeur}T00:00:00`) : new Date(valeur);
    return Number.isNaN(d.getTime()) ? null : d;
}

export function date(valeur) {
    const d = enDate(valeur);
    return d ? `${deuxChiffres(d.getDate())}/${deuxChiffres(d.getMonth() + 1)}/${d.getFullYear()}` : '—';
}

export function dateHeure(valeur) {
    const d = enDate(valeur);
    return d ? `${date(valeur)} ${deuxChiffres(d.getHours())}:${deuxChiffres(d.getMinutes())}` : '—';
}

export function dateCourte(valeur) {
    const d = enDate(valeur);
    return d ? `${deuxChiffres(d.getDate())}/${deuxChiffres(d.getMonth() + 1)} ${deuxChiffres(d.getHours())}:${deuxChiffres(d.getMinutes())}` : '—';
}

/** Date du jour au format des champs <input type="date"> (AAAA-MM-JJ). */
export function aujourdhui(decalageJours = 0) {
    const d = new Date();
    d.setDate(d.getDate() + decalageJours);
    return `${d.getFullYear()}-${deuxChiffres(d.getMonth() + 1)}-${deuxChiffres(d.getDate())}`;
}

export function premierJourDuMois() {
    const d = new Date();
    return `${d.getFullYear()}-${deuxChiffres(d.getMonth() + 1)}-01`;
}

export function tronquer(texte, longueur = 80) {
    const t = String(texte ?? '');
    return t.length > longueur ? `${t.slice(0, longueur - 1).trimEnd()}…` : t;
}

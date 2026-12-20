/*
 * Composants d'interface réutilisables : messages, confirmation, badges, pagination, formulaires.
 */
import { ErreurApi } from './api.js';
import { $, $$, html } from './outils.js';

/* ---------- Messages (toasts) ---------- */
const ICONES_MESSAGE = { success: 'bi-check-circle-fill', danger: 'bi-x-octagon-fill', warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };

export function message(texte, type = 'success') {
    if (!texte) return;
    const zone = $('#zoneMessages');
    const el = document.createElement('div');
    el.className = `alert alert-${type} shadow d-flex gap-2 align-items-start tp-message`;
    el.setAttribute('role', type === 'danger' ? 'alert' : 'status');
    el.innerHTML = String(html`<i class="bi ${ICONES_MESSAGE[type] || ICONES_MESSAGE.info} mt-1"></i><div class="flex-grow-1">${texte}</div><button type="button" class="btn-close" aria-label="Fermer"></button>`);
    $('.btn-close', el).addEventListener('click', () => el.remove());
    zone.appendChild(el);
    setTimeout(() => el.remove(), type === 'success' ? 6000 : 10000);
}

/** Affiche le message d'une erreur d'API (ou d'une erreur JavaScript). */
export function messageErreur(erreur) {
    if (erreur instanceof ErreurApi && erreur.statut === 401) return; // géré par la redirection vers la connexion
    message(erreur?.message || 'Une erreur inattendue est survenue.', 'danger');
    if (!(erreur instanceof ErreurApi)) console.error(erreur);
}

/* ---------- Fenêtre de confirmation ---------- */
export function confirmer({ titre = 'Confirmation', texte, bouton = 'Confirmer', classe = 'btn-danger', motif = false }) {
    return new Promise((resoudre) => {
        const el = $('#modaleConfirmation');
        $('#modaleConfirmationTitre', el).textContent = titre;
        $('#modaleConfirmationMessage', el).textContent = texte;
        const btn = $('#modaleConfirmationBouton', el);
        btn.textContent = bouton;
        btn.className = `btn ${classe}`;
        const zoneMotif = $('#modaleConfirmationMotif', el);
        zoneMotif.classList.toggle('d-none', !motif);
        $('textarea', zoneMotif).value = '';

        const modale = bootstrap.Modal.getOrCreateInstance(el);
        let confirme = false;
        const surClic = () => {
            confirme = true;
            modale.hide();
        };
        btn.addEventListener('click', surClic, { once: true });
        el.addEventListener('hidden.bs.modal', () => {
            btn.removeEventListener('click', surClic);
            resoudre(confirme ? { motif: $('textarea', zoneMotif).value.trim() } : null);
        }, { once: true });
        modale.show();
    });
}

/* ---------- Badges et petits composants ---------- */
const COULEURS = ['success', 'danger', 'warning', 'info', 'primary', 'secondary'];
export const badge = (texte, couleur = 'secondary', icone = null) =>
    html`<span class="badge badge-doux-${COULEURS.includes(couleur) ? couleur : 'secondary'}">${icone ? html`<i class="bi ${icone} me-1"></i>` : ''}${texte}</span>`;

export function etatStock(p) {
    if (!p.actif) return badge('Désactivé', 'secondary', 'bi-slash-circle');
    if (p.enRupture) return badge('Rupture', 'danger', 'bi-x-circle');
    if (p.enAlerte) return badge('Stock faible', 'warning', 'bi-exclamation-triangle');
    return badge('En stock', 'success', 'bi-check-circle');
}

export function jauge(p) {
    const reference = Math.max(p.seuilAlerte * 3, 1);
    const pourcentage = Math.min(100, Math.round((p.quantite / reference) * 100));
    const couleur = p.enRupture ? '#dc2626' : p.enAlerte ? '#d97706' : '#16a34a';
    const largeur = Math.max(pourcentage, p.quantite > 0 ? 4 : 0);
    return html`<div class="tp-jauge" title="${p.quantite} en stock / seuil ${p.seuilAlerte}"><span style="width:${largeur}%;background:${couleur}"></span></div>`;
}

export const typeMouvement = (m) => (m.entree
    ? badge('Entrée', 'success', 'bi-arrow-down-left')
    : badge('Sortie', 'primary', 'bi-arrow-up-right'));

export const statutCommande = (c) => badge(c.statutLibelle, c.statutCouleur);

export const actif = (estActif, oui = 'Actif', non = 'Inactif') =>
    html`<span class="badge badge-doux-${estActif ? 'success' : 'secondary'}"><i class="bi bi-circle-fill me-1" style="font-size:.45rem;vertical-align:middle"></i>${estActif ? oui : non}</span>`;

export function vide(icone, texte, lien = null, libelleLien = null) {
    return html`<div class="tp-vide"><i class="bi ${icone}"></i><p class="mb-2">${texte}</p>${lien ? html`<a href="${lien}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>${libelleLien}</a>` : ''}</div>`;
}

export const chargement = () => html`<div class="tp-vide"><div class="spinner-border text-primary" role="status"></div><p class="mt-3 mb-0">Chargement…</p></div>`;

/**
 * Pagination : les liens modifient seulement le paramètre « page » de l'adresse courante.
 * @param {{page:number,pages:number,total:number,debut:number,fin:number}} p
 * @param {(page:number) => string} lien
 */
export function pagination(p, lien) {
    if (!p || p.total === 0) return '';
    const pages = [];
    const debut = Math.max(1, p.page - 2);
    const fin = Math.min(p.pages, p.page + 2);
    for (let i = debut; i <= fin; i += 1) pages.push(i);

    return html`<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-3 border-top">
        <span class="small text-secondary">${p.debut}–${p.fin} sur ${p.total} élément(s)</span>
        ${p.pages > 1 ? html`<nav aria-label="Pagination"><ul class="pagination pagination-sm mb-0">
            <li class="page-item ${p.page <= 1 ? 'disabled' : ''}"><a class="page-link" href="${lien(p.page - 1)}" aria-label="Précédent">‹</a></li>
            ${pages.map((i) => html`<li class="page-item ${i === p.page ? 'active' : ''}"><a class="page-link" href="${lien(i)}">${i}</a></li>`)}
            <li class="page-item ${p.page >= p.pages ? 'disabled' : ''}"><a class="page-link" href="${lien(p.page + 1)}" aria-label="Suivant">›</a></li>
        </ul></nav>` : ''}
    </div>`;
}

/* ---------- Formulaires ---------- */
let compteurChamps = 0;

/**
 * Champ de formulaire Bootstrap. Le nom (« name ») suit le chemin attendu par l'API
 * (ex. « nouveauMotDePasse.first ») : les erreurs renvoyées par l'API s'affichent sous le bon champ.
 */
export function champ({
    nom, label, type = 'text', valeur = '', requis = false, aide = null, options = null, placeholder = '',
    col = 'col-12', attrs = '', desactive = false, lignes = 3, videOption = null,
}) {
    compteurChamps += 1;
    const id = `champ${compteurChamps}`;
    const commun = html`id="${id}" name="${nom}" ${requis ? html`required` : ''} ${desactive ? html`disabled` : ''}`;
    let saisie;
    if (type === 'select') {
        saisie = html`<select class="form-select" ${commun} ${attrs}>
            ${videOption !== null ? html`<option value="">${videOption}</option>` : ''}
            ${(options || []).map((o) => html`<option value="${o.valeur}" ${String(o.valeur) === String(valeur ?? '') ? 'selected' : ''}>${o.libelle}</option>`)}
        </select>`;
    } else if (type === 'textarea') {
        saisie = html`<textarea class="form-control" rows="${lignes}" placeholder="${placeholder}" ${commun} ${attrs}>${valeur ?? ''}</textarea>`;
    } else if (type === 'checkbox') {
        return html`<div class="${col} mb-3"><div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" ${commun} ${valeur ? 'checked' : ''} ${attrs}>
            <label class="form-check-label" for="${id}">${label}</label>
            <div class="invalid-feedback"></div>
        </div></div>`;
    } else {
        saisie = html`<input type="${type}" class="form-control" value="${valeur ?? ''}" placeholder="${placeholder}" ${commun} ${attrs}>`;
    }

    return html`<div class="${col} mb-3">
        <label class="form-label" for="${id}">${label}${requis ? html` <span class="text-danger">*</span>` : ''}</label>
        ${saisie}
        <div class="invalid-feedback"></div>
        ${aide ? html`<div class="form-text">${aide}</div>` : ''}
    </div>`;
}

/** Zone d'erreurs générales en tête de formulaire. */
export const zoneErreurs = () => html`<div class="alert alert-danger d-none" data-erreurs-globales role="alert"></div>`;

/** Lit un formulaire et construit l'objet JSON (noms à points → objets imbriqués). */
export function lireFormulaire(formulaire) {
    const donnees = {};
    $$('[name]', formulaire).forEach((el) => {
        if (el.disabled || !el.name || (el.type === 'radio' && !el.checked)) return;
        const valeur = el.type === 'checkbox' ? el.checked : el.value;
        const chemin = el.name.split('.');
        let cible = donnees;
        chemin.slice(0, -1).forEach((cle, i) => {
            if (cible[cle] === undefined) cible[cle] = /^\d+$/.test(chemin[i + 1]) ? [] : {};
            cible = cible[cle];
        });
        cible[chemin[chemin.length - 1]] = valeur;
    });
    // Les tableaux (lignes de commande) sont envoyés sans trous.
    const compacter = (o) => {
        if (Array.isArray(o)) return o.filter((x) => x !== undefined).map(compacter);
        if (o && typeof o === 'object') Object.keys(o).forEach((k) => { o[k] = compacter(o[k]); });
        return o;
    };
    return compacter(donnees);
}

export function effacerErreurs(formulaire) {
    $$('.is-invalid', formulaire).forEach((el) => el.classList.remove('is-invalid'));
    const globales = $('[data-erreurs-globales]', formulaire);
    if (globales) {
        globales.classList.add('d-none');
        globales.textContent = '';
    }
}

/** Affiche sous chaque champ l'erreur renvoyée par l'API (validation côté serveur). */
export function afficherErreurs(formulaire, erreur) {
    effacerErreurs(formulaire);
    const nonPlacees = [];
    Object.entries(erreur.erreurs || {}).forEach(([cle, texte]) => {
        const champCible = cle
            ? $$('[name]', formulaire).find((el) => el.name === cle || el.name.startsWith(`${cle}.`))
            : null;
        if (!champCible) {
            nonPlacees.push(texte);
            return;
        }
        champCible.classList.add('is-invalid');
        const retour = champCible.closest('.mb-3, .form-check, .tp-champ')?.querySelector('.invalid-feedback');
        if (retour) retour.textContent = texte;
    });
    const globales = $('[data-erreurs-globales]', formulaire);
    const textes = [erreur.message, ...nonPlacees].filter(Boolean);
    if (globales && textes.length) {
        globales.innerHTML = String(html`<i class="bi bi-exclamation-octagon-fill me-1"></i>${textes.join(' ')}`);
        globales.classList.remove('d-none');
        globales.scrollIntoView({ behavior: 'smooth', block: 'center' });
    } else if (textes.length) {
        message(textes.join(' '), 'danger');
    }
    $('.is-invalid', formulaire)?.focus();
}

/**
 * Gère l'envoi d'un formulaire : validation du navigateur, bouton désactivé pendant l'envoi,
 * affichage des erreurs de validation de l'API.
 */
export function brancherFormulaire(formulaire, traitement) {
    formulaire.setAttribute('novalidate', '');
    formulaire.addEventListener('submit', async (e) => {
        e.preventDefault();
        effacerErreurs(formulaire);
        if (!formulaire.checkValidity()) {
            formulaire.classList.add('was-validated');
            $(':invalid', formulaire)?.focus();
            return;
        }
        formulaire.classList.remove('was-validated');
        const bouton = e.submitter || $('[type=submit]', formulaire);
        const contenuBouton = bouton?.innerHTML;
        if (bouton) {
            bouton.disabled = true;
            bouton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Envoi…';
        }
        try {
            await traitement(lireFormulaire(formulaire), formulaire);
        } catch (erreur) {
            if (erreur instanceof ErreurApi && erreur.statut === 422 && Object.keys(erreur.erreurs).length) {
                afficherErreurs(formulaire, erreur);
            } else if (erreur instanceof ErreurApi) {
                // Y compris 401 : identifiants refusés ou compte utilisé dans le mauvais espace.
                afficherErreurs(formulaire, { message: erreur.message, erreurs: {} });
            } else {
                messageErreur(erreur);
            }
        } finally {
            if (bouton && bouton.isConnected) {
                bouton.disabled = false;
                bouton.innerHTML = contenuBouton;
            }
        }
    });
}

/** Bouton « afficher le mot de passe ». */
export function brancherVoirMotDePasse(conteneur) {
    $$('[data-voir-mdp]', conteneur).forEach((btn) => btn.addEventListener('click', () => {
        const saisie = btn.parentElement.querySelector('input');
        const visible = saisie.type === 'text';
        saisie.type = visible ? 'password' : 'text';
        btn.innerHTML = visible ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
    }));
}

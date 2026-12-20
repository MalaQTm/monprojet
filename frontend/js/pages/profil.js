/* Profil de l'utilisateur connecté (changement de mot de passe) et notifications. */
import { api } from '../api.js';
import { afficherPage, rafraichirCompteurs } from '../layout.js';
import { $, dateHeure, html } from '../outils.js';
import { lien, naviguer, recharger } from '../routeur.js';
import { session } from '../session.js';
import { badge, brancherFormulaire, champ, message, messageErreur, pagination, vide, zoneErreurs } from '../ui.js';

/** Formulaire de changement de mot de passe (partagé avec l'espace fournisseur). */
export function formulaireMotDePasse() {
    return html`<form id="formulaireMotDePasse" class="card">
        <div class="card-header"><i class="bi bi-key me-2 text-primary"></i>Changer mon mot de passe</div>
        <div class="card-body p-4">
            ${zoneErreurs()}
            ${champ({ nom: 'motDePasseActuel', label: 'Mot de passe actuel', type: 'password', requis: true, attrs: html`autocomplete="current-password"` })}
            ${champ({ nom: 'nouveauMotDePasse.first', label: 'Nouveau mot de passe', type: 'password', requis: true, aide: '8 caractères minimum, avec au moins une lettre et un chiffre.', attrs: html`autocomplete="new-password" minlength="8"` })}
            ${champ({ nom: 'nouveauMotDePasse.second', label: 'Confirmation', type: 'password', requis: true, attrs: html`autocomplete="new-password"` })}
        </div>
        <div class="card-footer bg-white d-flex justify-content-end p-3"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Modifier le mot de passe</button></div>
    </form>`;
}

export function brancherMotDePasse(zone) {
    const formulaire = $('#formulaireMotDePasse', zone);
    brancherFormulaire(formulaire, async (donnees) => {
        const r = await api.post('/profil/mot-de-passe', donnees);
        message(r.message);
        formulaire.reset();
    });
}

export async function pageProfil() {
    if (session.aLeRole('ROLE_FOURNISSEUR')) {
        naviguer('/espace-fournisseur/profil');
        return;
    }
    const { utilisateur: u } = await api.get('/profil');
    const zone = afficherPage({
        titre: 'Mon profil',
        contenu: html`<div class="row g-3">
            <div class="col-lg-5"><div class="card"><div class="card-body text-center p-4">
                <span class="tp-avatar mx-auto mb-3" style="width:72px;height:72px;font-size:1.5rem">${u.initiales}</span>
                <h2 class="h5 fw-bold mb-1">${u.nom}</h2>
                <div class="text-secondary mb-2">${u.email}</div>
                ${badge(u.roleLibelle, 'primary')}
                <dl class="tp-dl text-start mt-4 mb-0">
                    <dt>Compte créé le</dt><dd>${dateHeure(u.dateCreation)}</dd>
                    <dt>Dernière connexion</dt><dd class="mb-0">${dateHeure(u.derniereConnexion)}</dd>
                </dl>
            </div></div></div>
            <div class="col-lg-7">${formulaireMotDePasse()}</div>
        </div>`,
    });
    brancherMotDePasse(zone);
}

export async function pageNotifications({ query }) {
    const donnees = await api.get('/notifications', { page: query.page });
    const zone = afficherPage({
        titre: 'Notifications',
        sousTitre: 'Alertes de stock, suivi des commandes et paiements.',
        actions: html`<button class="btn btn-light" data-tout-lire-page><i class="bi bi-check2-all me-1"></i>Tout marquer comme lu</button>`,
        contenu: html`<div class="card">
            <ul class="list-group list-group-flush">${donnees.elements.length ? donnees.elements.map((n) => html`
                <li class="list-group-item d-flex gap-3 py-3 ${n.lue ? '' : 'bg-primary-subtle bg-opacity-25'}">
                    <i class="bi ${n.icone} fs-5 mt-1"></i>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between gap-2"><strong>${n.titre}</strong><span class="small text-secondary text-nowrap">${dateHeure(n.dateCreation)}</span></div>
                        <div class="text-secondary small">${n.message}</div>
                        ${n.lien || !n.lue ? html`<button class="btn btn-link btn-sm p-0 mt-1" data-ouvrir="${n.id}">${n.lien ? 'Ouvrir' : 'Marquer comme lue'}</button>` : ''}
                    </div>
                </li>`) : html`<li class="list-group-item">${vide('bi-bell-slash', 'Aucune notification.')}</li>`}
            </ul>
            ${pagination(donnees.pagination, (page) => lien('/notifications', { page }))}
        </div>`,
    });

    zone.addEventListener('click', async (e) => {
        try {
            const ouvrir = e.target.closest('[data-ouvrir]');
            if (ouvrir) {
                const { lien: cible } = await api.post(`/notifications/${ouvrir.dataset.ouvrir}/lue`);
                if (cible) {
                    naviguer(cible);
                } else {
                    recharger();
                }
                return;
            }
            if (e.target.closest('[data-tout-lire-page]')) {
                message((await api.post('/notifications/tout-lire')).message);
                await rafraichirCompteurs('/notifications');
                recharger();
            }
        } catch (erreur) {
            messageErreur(erreur);
        }
    });
}

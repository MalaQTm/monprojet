/* Gestion des comptes utilisateurs — réservée à l'administrateur. */
import { api } from '../api.js';
import { afficherPage } from '../layout.js';
import { $, dateHeure, html } from '../outils.js';
import { lien, naviguer, recharger } from '../routeur.js';
import { session } from '../session.js';
import {
    actif, badge, brancherFormulaire, champ, confirmer, message, messageErreur, pagination, vide, zoneErreurs,
} from '../ui.js';

const COULEUR_ROLE = { administrateur: 'danger', gestionnaire: 'primary', fournisseur: 'info' };

export async function pageUtilisateurs({ query }) {
    const [donnees, ref] = await Promise.all([api.get('/utilisateurs', query), session.chargerReferentiels()]);
    const moi = session.utilisateur.id;

    const zone = afficherPage({
        titre: 'Utilisateurs',
        sousTitre: 'Comptes d\'accès à l\'application et attribution des rôles.',
        actions: html`<a href="#/utilisateurs/nouveau" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Nouvel utilisateur</a>`,
        contenu: html`
        <form class="tp-filtres" id="filtres"><div class="row g-2 align-items-end">
            <div class="col-md-5"><label class="form-label small" for="fq">Recherche</label>
                <input type="search" id="fq" name="q" class="form-control" value="${query.q || ''}" placeholder="Nom ou e-mail"></div>
            <div class="col-md-3"><label class="form-label small" for="fr">Rôle</label>
                <select id="fr" name="role" class="form-select"><option value="">Tous les rôles</option>
                ${Object.entries(ref.roles).map(([v, l]) => html`<option value="${v}" ${v === query.role ? 'selected' : ''}>${l}</option>`)}</select></div>
            <div class="col-md-2"><label class="form-label small" for="fs">Statut</label>
                <select id="fs" name="statut" class="form-select"><option value="">Tous</option>
                    <option value="actif" ${query.statut === 'actif' ? 'selected' : ''}>Actifs</option>
                    <option value="inactif" ${query.statut === 'inactif' ? 'selected' : ''}>Désactivés</option></select></div>
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel"></i></button>
                <a href="#/utilisateurs" class="btn btn-light" title="Réinitialiser"><i class="bi bi-x-lg"></i></a></div>
        </div></form>
        <div class="card">
            <div class="table-responsive"><table class="table table-hover">
                <thead><tr><th>Utilisateur</th><th>Rôle</th><th>Fournisseur</th><th>Dernière connexion</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
                <tbody>${donnees.elements.length ? donnees.elements.map((u) => html`<tr class="${u.actif ? '' : 'tp-ligne-inactive'}">
                    <td><div class="d-flex align-items-center gap-2"><span class="tp-avatar">${u.initiales}</span>
                        <div><div class="fw-semibold">${u.nom}${u.id === moi ? html` <span class="badge badge-doux-secondary">vous</span>` : ''}</div><div class="small text-secondary">${u.email}</div></div></div></td>
                    <td>${badge(u.roleLibelle, COULEUR_ROLE[u.role])}</td>
                    <td class="small">${u.fournisseur?.nomEntreprise || '—'}</td>
                    <td class="small text-secondary">${u.derniereConnexion ? dateHeure(u.derniereConnexion) : 'Jamais'}</td>
                    <td>${actif(u.actif, 'Actif', 'Désactivé')}</td>
                    <td class="text-end text-nowrap">
                        <a href="#/utilisateurs/${u.id}/modifier" class="btn btn-sm btn-light" title="Modifier"><i class="bi bi-pencil"></i></a>
                        ${u.id !== moi ? html`
                            <button class="btn btn-sm btn-light" title="${u.actif ? 'Désactiver' : 'Activer'}" data-statut="${u.id}" data-nom="${u.nom}" data-actif="${u.actif ? '1' : '0'}"><i class="bi ${u.actif ? 'bi-person-slash' : 'bi-person-check'}"></i></button>
                            <button class="btn btn-sm btn-light" title="Supprimer" data-supprimer="${u.id}" data-nom="${u.nom}"><i class="bi bi-trash text-danger"></i></button>` : ''}
                    </td>
                </tr>`) : html`<tr><td colspan="6">${vide('bi-people', 'Aucun utilisateur trouvé.')}</td></tr>`}</tbody>
            </table></div>
            ${pagination(donnees.pagination, (page) => lien('/utilisateurs', { ...query, page }))}
        </div>`,
    });

    $('#filtres', zone).addEventListener('submit', (e) => {
        e.preventDefault();
        naviguer('/utilisateurs', { q: e.target.q.value.trim(), role: e.target.role.value, statut: e.target.statut.value });
    });

    zone.addEventListener('click', async (e) => {
        const statut = e.target.closest('[data-statut]');
        const suppression = e.target.closest('[data-supprimer]');
        if (!statut && !suppression) return;
        try {
            if (statut) {
                const estActif = statut.dataset.actif === '1';
                const ok = await confirmer({
                    titre: estActif ? 'Désactiver le compte' : 'Activer le compte',
                    texte: estActif ? `${statut.dataset.nom} ne pourra plus se connecter. Son historique est conservé.` : `${statut.dataset.nom} pourra de nouveau se connecter.`,
                    bouton: estActif ? 'Désactiver' : 'Activer',
                    classe: estActif ? 'btn-warning' : 'btn-success',
                });
                if (!ok) return;
                message((await api.post(`/utilisateurs/${statut.dataset.statut}/statut`)).message);
            } else {
                const ok = await confirmer({
                    titre: 'Supprimer le compte',
                    texte: `Supprimer définitivement le compte de ${suppression.dataset.nom} ? Un compte ayant déjà enregistré des mouvements ou des commandes doit être désactivé.`,
                    bouton: 'Supprimer',
                });
                if (!ok) return;
                message((await api.supprimer(`/utilisateurs/${suppression.dataset.supprimer}`)).message);
            }
            recharger();
        } catch (erreur) {
            messageErreur(erreur);
        }
    });
}

export async function pageFormulaireUtilisateur({ params, query }) {
    const creation = !params.id;
    const [ref, existant] = await Promise.all([
        session.chargerReferentiels(),
        creation ? Promise.resolve(null) : api.get(`/utilisateurs/${params.id}`),
    ]);
    const u = existant?.utilisateur || { nom: '', email: '', role: query.role || 'gestionnaire', fournisseur: query.fournisseur ? { id: Number(query.fournisseur) } : null, actif: true };

    const zone = afficherPage({
        titre: creation ? 'Nouvel utilisateur' : `Modifier le compte de ${u.nom}`,
        filAriane: [['Utilisateurs', '/utilisateurs']],
        contenu: html`<form id="formulaire" class="card" style="max-width:820px"><div class="card-body p-4">
            ${zoneErreurs()}
            <div class="row">
                ${champ({ nom: 'nom', label: 'Nom complet', requis: true, valeur: u.nom, col: 'col-md-6', placeholder: 'Prénom Nom', attrs: html`maxlength="100"` })}
                ${champ({ nom: 'email', label: 'Adresse e-mail (identifiant de connexion)', type: 'email', requis: true, valeur: u.email, col: 'col-md-6', placeholder: 'prenom.nom@technoplus.ma' })}
                ${champ({ nom: 'role', label: 'Rôle', type: 'select', requis: true, valeur: u.role, col: 'col-md-6', options: Object.entries(ref.roles).map(([v, l]) => ({ valeur: v, libelle: l })) })}
                <div class="col-md-6" id="zoneFournisseur">
                    ${champ({ nom: 'fournisseur', label: 'Fournisseur rattaché', type: 'select', valeur: u.fournisseur?.id, col: '', videOption: '— Sélectionner —', options: ref.fournisseurs.map((f) => ({ valeur: f.id, libelle: f.nomEntreprise })) })}
                </div>
                ${champ({ nom: 'motDePasseClair.first', label: creation ? 'Mot de passe' : 'Nouveau mot de passe', type: 'password', requis: creation, col: 'col-md-6', aide: creation ? '8 caractères minimum, avec au moins une lettre et un chiffre.' : 'Laisser vide pour conserver le mot de passe actuel.', attrs: html`autocomplete="new-password" minlength="8"` })}
                ${champ({ nom: 'motDePasseClair.second', label: 'Confirmation du mot de passe', type: 'password', requis: creation, col: 'col-md-6', attrs: html`autocomplete="new-password"` })}
                ${champ({ nom: 'actif', label: 'Compte actif', type: 'checkbox', valeur: u.actif })}
            </div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-end gap-2 p-3">
            <a href="#/utilisateurs" class="btn btn-light">Annuler</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>${creation ? 'Créer le compte' : 'Enregistrer'}</button>
        </div></form>`,
    });

    const formulaire = $('#formulaire', zone);
    const majFournisseur = () => {
        const estFournisseur = formulaire.elements.role.value === 'fournisseur';
        $('#zoneFournisseur', zone).classList.toggle('d-none', !estFournisseur);
        formulaire.elements.fournisseur.required = estFournisseur;
    };
    formulaire.elements.role.addEventListener('change', majFournisseur);
    majFournisseur();

    brancherFormulaire(formulaire, async (donnees) => {
        if (donnees.motDePasseClair.first !== donnees.motDePasseClair.second) {
            const champConfirmation = formulaire.elements['motDePasseClair.second'];
            champConfirmation.classList.add('is-invalid');
            champConfirmation.closest('.mb-3').querySelector('.invalid-feedback').textContent = 'Les deux mots de passe ne correspondent pas.';
            return;
        }
        if (donnees.role !== 'fournisseur') donnees.fournisseur = '';
        const r = creation ? await api.post('/utilisateurs', donnees) : await api.put(`/utilisateurs/${u.id}`, donnees);
        message(r.message);
        naviguer('/utilisateurs');
    });
}

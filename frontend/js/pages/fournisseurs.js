/* Gestion des fournisseurs — CRUD (4.4). */
import { api } from '../api.js';
import { afficherPage } from '../layout.js';
import { $, date, dh, html } from '../outils.js';
import { lien, naviguer } from '../routeur.js';
import { session } from '../session.js';
import {
    actif, brancherFormulaire, champ, confirmer, etatStock, message, messageErreur, pagination, statutCommande, vide, zoneErreurs,
} from '../ui.js';

export async function pageFournisseurs({ query }) {
    const statut = query.statut || 'actif';
    const donnees = await api.get('/fournisseurs', { ...query, statut });

    const zone = afficherPage({
        titre: 'Fournisseurs',
        sousTitre: 'Partenaires qui approvisionnent TechnoPlus.',
        actions: html`<a href="#/fournisseurs/nouveau" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Ajouter un fournisseur</a>`,
        contenu: html`
        <form class="tp-filtres" id="filtres"><div class="row g-2 align-items-end">
            <div class="col-md-6"><label class="form-label small" for="fq">Recherche</label>
                <input type="search" id="fq" name="q" class="form-control" value="${query.q || ''}" placeholder="Entreprise, contact, e-mail ou téléphone"></div>
            <div class="col-md-3"><label class="form-label small" for="fs">Statut</label>
                <select id="fs" name="statut" class="form-select">
                    ${[['actif', 'Actifs'], ['inactif', 'Inactifs'], ['tous', 'Tous']].map(([v, l]) => html`<option value="${v}" ${v === statut ? 'selected' : ''}>${l}</option>`)}
                </select></div>
            <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filtrer</button>
                <a href="#/fournisseurs" class="btn btn-light" title="Réinitialiser"><i class="bi bi-x-lg"></i></a></div>
        </div></form>
        <div class="card">
            <div class="table-responsive"><table class="table table-hover">
                <thead><tr><th>Entreprise</th><th>Contact</th><th>Téléphone</th><th>E-mail</th><th class="text-end">Produits</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
                <tbody>${donnees.elements.length ? donnees.elements.map((f) => html`<tr class="${f.actif ? '' : 'tp-ligne-inactive'}">
                    <td><a href="#/fournisseurs/${f.id}" class="fw-semibold text-body">${f.nomEntreprise}</a></td>
                    <td>${f.nomContact}</td>
                    <td class="text-nowrap">${f.telephone}</td>
                    <td class="small">${f.email}</td>
                    <td class="text-end">${f.nbProduits}</td>
                    <td>${actif(f.actif)}</td>
                    <td class="text-end text-nowrap">
                        <a href="#/commandes/nouvelle?fournisseur=${f.id}" class="btn btn-sm btn-light ${f.actif ? '' : 'disabled'}" title="Commander"><i class="bi bi-cart-plus"></i></a>
                        <a href="#/fournisseurs/${f.id}/modifier" class="btn btn-sm btn-light" title="Modifier"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>`) : html`<tr><td colspan="7">${vide('bi-truck', 'Aucun fournisseur trouvé.', '#/fournisseurs/nouveau', 'Ajouter un fournisseur')}</td></tr>`}</tbody>
            </table></div>
            ${pagination(donnees.pagination, (page) => lien('/fournisseurs', { ...query, page }))}
        </div>`,
    });

    $('#filtres', zone).addEventListener('submit', (e) => {
        e.preventDefault();
        naviguer('/fournisseurs', { q: e.target.q.value.trim(), statut: e.target.statut.value });
    });
}

export async function pageFournisseur({ params }) {
    const d = await api.get(`/fournisseurs/${params.id}`);
    const f = d.fournisseur;

    const zone = afficherPage({
        titre: f.nomEntreprise,
        filAriane: [['Fournisseurs', '/fournisseurs']],
        sousTitre: actif(f.actif),
        actions: html`
            ${f.actif ? html`<a href="#/commandes/nouvelle?fournisseur=${f.id}" class="btn btn-primary"><i class="bi bi-cart-plus me-1"></i>Passer une commande</a>` : ''}
            <a href="#/fournisseurs/${f.id}/modifier" class="btn btn-light"><i class="bi bi-pencil me-1"></i>Modifier</a>
            <button class="btn btn-light" data-statut><i class="bi ${f.actif ? 'bi-slash-circle' : 'bi-check-circle'} me-1"></i>${f.actif ? 'Désactiver' : 'Réactiver'}</button>
            <button class="btn btn-outline-danger" data-supprimer><i class="bi bi-trash me-1"></i>Supprimer</button>`,
        contenu: html`
        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card mb-3"><div class="card-header"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Coordonnées</div><div class="card-body">
                    <dl class="tp-dl mb-0">
                        <dt>Contact</dt><dd>${f.nomContact}</dd>
                        <dt>Téléphone</dt><dd>${f.telephone}</dd>
                        <dt>E-mail</dt><dd><a href="mailto:${f.email}">${f.email}</a></dd>
                        <dt>Adresse</dt><dd style="white-space:pre-line">${f.adresse || '—'}</dd>
                        <dt>Partenaire depuis</dt><dd>${date(f.dateCreation)}</dd>
                        <dt>Total payé</dt><dd class="mb-0 fw-bold">${dh(d.totalPaye)}</dd>
                    </dl>
                </div></div>
                <div class="card"><div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-person-badge me-2 text-primary"></i>Comptes d'accès</span>
                    ${session.aLeRole('ROLE_ADMIN') ? html`<a href="#/utilisateurs/nouveau?role=fournisseur&fournisseur=${f.id}" class="small fw-semibold">Créer un compte</a>` : ''}
                </div>
                <ul class="list-group list-group-flush">${d.comptes.length ? d.comptes.map((u) => html`<li class="list-group-item d-flex justify-content-between align-items-center">
                    <div><div class="fw-semibold small">${u.nom}</div><div class="small text-secondary">${u.email}</div></div>${actif(u.actif)}</li>`)
                    : html`<li class="list-group-item small text-secondary">Aucun compte : ce fournisseur n'a pas accès à l'espace fournisseur.</li>`}
                </ul></div>
            </div>
            <div class="col-lg-8">
                <div class="card mb-3"><div class="card-header"><i class="bi bi-laptop me-2 text-primary"></i>Produits fournis (${d.produits.length})</div>
                    <div class="table-responsive"><table class="table table-hover">
                        <thead><tr><th>Produit</th><th class="text-end">Prix d'achat</th><th class="text-end">Stock</th><th>État</th></tr></thead>
                        <tbody>${d.produits.length ? d.produits.map((p) => html`<tr>
                            <td><a href="#/produits/${p.id}" class="fw-semibold text-body">${p.nom}</a> <span class="tp-ref">${p.reference}</span></td>
                            <td class="text-end">${dh(p.prixAchat)}</td><td class="text-end">${p.quantite}</td><td>${etatStock(p)}</td>
                        </tr>`) : html`<tr><td colspan="4">${vide('bi-inbox', 'Aucun produit associé.')}</td></tr>`}</tbody>
                    </table></div>
                </div>
                <div class="card"><div class="card-header"><i class="bi bi-cart3 me-2 text-primary"></i>Dernières commandes</div>
                    <div class="table-responsive"><table class="table table-hover">
                        <thead><tr><th>Référence</th><th>Date</th><th class="text-end">Montant HT</th><th>Statut</th></tr></thead>
                        <tbody>${d.commandes.length ? d.commandes.map((c) => html`<tr>
                            <td><a href="#/commandes/${c.id}" class="fw-semibold">${c.reference}</a></td>
                            <td class="small">${date(c.dateCommande)}</td><td class="text-end">${dh(c.montantTotal)}</td><td>${statutCommande(c)}</td>
                        </tr>`) : html`<tr><td colspan="4">${vide('bi-cart', 'Aucune commande passée à ce fournisseur.')}</td></tr>`}</tbody>
                    </table></div>
                </div>
            </div>
        </div>`,
    });

    $('[data-statut]', zone).addEventListener('click', async () => {
        const ok = await confirmer({
            titre: f.actif ? 'Désactiver le fournisseur' : 'Réactiver le fournisseur',
            texte: f.actif ? `« ${f.nomEntreprise} » ne pourra plus recevoir de commandes et ses comptes ne pourront plus se connecter.` : `« ${f.nomEntreprise} » sera de nouveau disponible.`,
            bouton: f.actif ? 'Désactiver' : 'Réactiver',
            classe: f.actif ? 'btn-warning' : 'btn-success',
        });
        if (!ok) return;
        try {
            const r = await api.post(`/fournisseurs/${f.id}/statut`);
            session.invaliderReferentiels();
            message(r.message);
            naviguer(`/fournisseurs/${f.id}`);
        } catch (erreur) {
            messageErreur(erreur);
        }
    });

    $('[data-supprimer]', zone).addEventListener('click', async () => {
        const ok = await confirmer({
            titre: 'Supprimer le fournisseur',
            texte: `Supprimer « ${f.nomEntreprise} » ? S'il est lié à des produits, mouvements ou commandes, il sera seulement désactivé.`,
            bouton: 'Supprimer',
        });
        if (!ok) return;
        try {
            const r = await api.supprimer(`/fournisseurs/${f.id}`);
            session.invaliderReferentiels();
            message(r.message, r.resultat === 'desactive' ? 'warning' : 'success');
            naviguer(r.resultat === 'desactive' ? `/fournisseurs/${f.id}` : '/fournisseurs');
        } catch (erreur) {
            messageErreur(erreur);
        }
    });
}

/** Champs de coordonnées, partagés avec le profil de l'espace fournisseur. */
export function champsFournisseur(f, { nomModifiable = true } = {}) {
    return html`<div class="row">
        ${champ({ nom: 'nomEntreprise', label: 'Nom de l\'entreprise', requis: nomModifiable, valeur: f.nomEntreprise, desactive: !nomModifiable, placeholder: 'Ex. : Maroc Informatique SARL', attrs: html`maxlength="150"` })}
        ${champ({ nom: 'nomContact', label: 'Nom du contact', requis: true, valeur: f.nomContact, col: 'col-md-6', placeholder: 'Prénom Nom', attrs: html`maxlength="100"` })}
        ${champ({ nom: 'telephone', label: 'Téléphone', type: 'tel', requis: true, valeur: f.telephone, col: 'col-md-6', placeholder: '0522 00 00 00', attrs: html`pattern="\\+?[0-9 .\\-]{8,20}"` })}
        ${champ({ nom: 'email', label: 'Adresse e-mail', type: 'email', requis: true, valeur: f.email, placeholder: 'contact@fournisseur.ma' })}
        ${champ({ nom: 'adresse', label: 'Adresse', type: 'textarea', valeur: f.adresse, placeholder: 'Rue, quartier, ville', attrs: html`maxlength="500"` })}
    </div>`;
}

export async function pageFormulaireFournisseur({ params }) {
    const creation = !params.id;
    const f = creation ? { nomEntreprise: '', nomContact: '', telephone: '', email: '', adresse: '' } : (await api.get(`/fournisseurs/${params.id}`)).fournisseur;

    const zone = afficherPage({
        titre: creation ? 'Ajouter un fournisseur' : `Modifier « ${f.nomEntreprise} »`,
        filAriane: creation ? [['Fournisseurs', '/fournisseurs']] : [['Fournisseurs', '/fournisseurs'], [f.nomEntreprise, `/fournisseurs/${f.id}`]],
        contenu: html`<form id="formulaire" class="card" style="max-width:820px"><div class="card-body p-4">
            ${zoneErreurs()}
            ${champsFournisseur(f)}
        </div>
        <div class="card-footer bg-white d-flex justify-content-end gap-2 p-3">
            <a href="${creation ? '#/fournisseurs' : `#/fournisseurs/${f.id}`}" class="btn btn-light">Annuler</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>${creation ? 'Ajouter le fournisseur' : 'Enregistrer'}</button>
        </div></form>`,
    });

    brancherFormulaire($('#formulaire', zone), async (donnees) => {
        const r = creation ? await api.post('/fournisseurs', donnees) : await api.put(`/fournisseurs/${f.id}`, donnees);
        session.invaliderReferentiels();
        message(r.message);
        naviguer(`/fournisseurs/${r.fournisseur.id}`);
    });
}

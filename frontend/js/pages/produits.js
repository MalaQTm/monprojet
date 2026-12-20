/* Gestion des produits — CRUD (4.2), recherche, filtres et tri. */
import { api } from '../api.js';
import { afficherPage } from '../layout.js';
import { $, $$, dateHeure, dh, html } from '../outils.js';
import { lien, naviguer } from '../routeur.js';
import { session } from '../session.js';
import {
    brancherFormulaire, champ, confirmer, etatStock, jauge, message, messageErreur, pagination, typeMouvement, vide, zoneErreurs,
} from '../ui.js';

const ETATS = [
    { valeur: 'actif', libelle: 'Produits actifs' },
    { valeur: 'alerte', libelle: 'Stock faible' },
    { valeur: 'rupture', libelle: 'En rupture' },
    { valeur: 'inactif', libelle: 'Désactivés' },
    { valeur: 'tous', libelle: 'Tous les produits' },
];

function enteteTri(libelle, colonne, query, classe = '') {
    const actif = (query.tri || 'nom') === colonne;
    const ordreActuel = (query.ordre || 'ASC').toUpperCase();
    const ordre = actif && ordreActuel === 'ASC' ? 'DESC' : 'ASC';
    return html`<th class="${classe}"><a href="${lien('/produits', { ...query, tri: colonne, ordre, page: 1 })}" class="text-reset">
        ${libelle} ${actif ? html`<i class="bi bi-caret-${ordreActuel === 'ASC' ? 'up' : 'down'}-fill"></i>` : html`<i class="bi bi-arrow-down-up opacity-25"></i>`}
    </a></th>`;
}

export async function pageProduits({ query }) {
    const [donnees, ref] = await Promise.all([api.get('/produits', query), session.chargerReferentiels()]);
    const etat = query.etat || 'actif';

    const zone = afficherPage({
        titre: 'Produits',
        sousTitre: 'Catalogue du matériel informatique et niveaux de stock.',
        actions: html`<a href="#/produits/nouveau" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Ajouter un produit</a>`,
        contenu: html`
        <form class="tp-filtres" id="filtres">
            <div class="row g-2 align-items-end">
                <div class="col-md-5"><label class="form-label small" for="fq">Recherche</label>
                    <input type="search" id="fq" name="q" class="form-control" value="${query.q || ''}" placeholder="Nom, référence ou description"></div>
                <div class="col-md-3"><label class="form-label small" for="fc">Catégorie</label>
                    <select id="fc" name="categorie" class="form-select"><option value="">Toutes les catégories</option>
                    ${ref.categories.map((c) => html`<option value="${c.id}" ${String(c.id) === query.categorie ? 'selected' : ''}>${c.nom}</option>`)}</select></div>
                <div class="col-md-2"><label class="form-label small" for="fe">État</label>
                    <select id="fe" name="etat" class="form-select">${ETATS.map((e) => html`<option value="${e.valeur}" ${e.valeur === etat ? 'selected' : ''}>${e.libelle}</option>`)}</select></div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filtrer</button>
                    <a href="#/produits" class="btn btn-light" title="Réinitialiser"><i class="bi bi-x-lg"></i></a>
                </div>
            </div>
        </form>
        <div class="card">
            <div class="table-responsive"><table class="table table-hover">
                <thead><tr>
                    ${enteteTri('Produit', 'nom', query)}
                    ${enteteTri('Catégorie', 'categorie', query)}
                    ${enteteTri('Prix de vente', 'prix', query, 'text-end')}
                    ${enteteTri('Stock', 'quantite', query, 'text-end')}
                    <th>État</th><th class="text-end">Actions</th>
                </tr></thead>
                <tbody>${donnees.elements.length ? donnees.elements.map((p) => html`<tr class="${p.actif ? '' : 'tp-ligne-inactive'}">
                    <td style="min-width:240px"><a href="#/produits/${p.id}" class="fw-semibold text-body">${p.nom}</a>
                        <div class="small"><span class="tp-ref">${p.reference}</span>${p.fournisseur ? html` <span class="text-secondary">· ${p.fournisseur.nomEntreprise}</span>` : ''}</div></td>
                    <td>${p.categorie?.nom}</td>
                    <td class="text-end text-nowrap">${dh(p.prixVente)}</td>
                    <td class="text-end" style="min-width:110px"><span class="fw-bold">${p.quantite}</span> <span class="small text-secondary">/ seuil ${p.seuilAlerte}</span>${jauge(p)}</td>
                    <td>${etatStock(p)}</td>
                    <td class="text-end text-nowrap">
                        <a href="#/mouvements/entree?produit=${p.id}" class="btn btn-sm btn-light" title="Entrée de stock"><i class="bi bi-box-arrow-in-down text-success"></i></a>
                        <a href="#/mouvements/sortie?produit=${p.id}" class="btn btn-sm btn-light" title="Sortie de stock"><i class="bi bi-box-arrow-up text-primary"></i></a>
                        <a href="#/produits/${p.id}/modifier" class="btn btn-sm btn-light" title="Modifier"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>`) : html`<tr><td colspan="6">${vide('bi-search', 'Aucun produit ne correspond à ces critères.', '#/produits/nouveau', 'Ajouter un produit')}</td></tr>`}</tbody>
            </table></div>
            ${pagination(donnees.pagination, (page) => lien('/produits', { ...query, page }))}
        </div>`,
    });

    $('#filtres', zone).addEventListener('submit', (e) => {
        e.preventDefault();
        const f = e.target;
        naviguer('/produits', { q: f.q.value.trim(), categorie: f.categorie.value, etat: f.etat.value, tri: query.tri, ordre: query.ordre });
    });
}

export async function pageProduit({ params }) {
    const { produit: p, mouvements, nbMouvements } = await api.get(`/produits/${params.id}`);

    const zone = afficherPage({
        titre: p.nom,
        filAriane: [['Produits', '/produits']],
        sousTitre: html`<span class="tp-ref">${p.reference}</span> ${etatStock(p)}`,
        actions: html`
            ${p.actif ? html`<a href="#/mouvements/entree?produit=${p.id}" class="btn btn-success"><i class="bi bi-box-arrow-in-down me-1"></i>Entrée</a>
            <a href="#/mouvements/sortie?produit=${p.id}" class="btn btn-primary"><i class="bi bi-box-arrow-up me-1"></i>Sortie</a>` : ''}
            <a href="#/produits/${p.id}/modifier" class="btn btn-light"><i class="bi bi-pencil me-1"></i>Modifier</a>
            <button class="btn btn-light" data-statut><i class="bi ${p.actif ? 'bi-slash-circle' : 'bi-check-circle'} me-1"></i>${p.actif ? 'Désactiver' : 'Réactiver'}</button>
            <button class="btn btn-outline-danger" data-supprimer><i class="bi bi-trash me-1"></i>Supprimer</button>`,
        contenu: html`
        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card mb-3"><div class="card-body text-center py-4">
                    <div class="tp-kpi-libelle mb-1">Quantité en stock</div>
                    <div class="display-5 fw-bold ${p.enRupture ? 'text-danger' : p.enAlerte ? 'text-warning' : 'text-success'}">${p.quantite}</div>
                    <div class="small text-secondary mb-2">Seuil d'alerte : ${p.seuilAlerte}</div>
                    ${jauge(p)}
                </div></div>
                <div class="card"><div class="card-body">
                    <dl class="tp-dl mb-0">
                        <dt>Prix d'achat</dt><dd>${dh(p.prixAchat)}</dd>
                        <dt>Prix de vente</dt><dd>${dh(p.prixVente)}</dd>
                        <dt>Marge unitaire</dt><dd class="${p.marge < 0 ? 'text-danger' : 'text-success'}">${dh(p.marge)}</dd>
                        <dt>Valeur du stock (achat)</dt><dd class="mb-0">${dh(p.valeurStock)}</dd>
                    </dl>
                </div></div>
            </div>
            <div class="col-lg-8">
                <div class="card mb-3"><div class="card-header"><i class="bi bi-info-circle me-2 text-primary"></i>Informations</div><div class="card-body">
                    <dl class="row tp-dl mb-0">
                        <dt class="col-sm-4">Catégorie</dt><dd class="col-sm-8">${p.categorie?.nom}</dd>
                        <dt class="col-sm-4">Fournisseur principal</dt><dd class="col-sm-8">${p.fournisseur ? html`<a href="#/fournisseurs/${p.fournisseur.id}">${p.fournisseur.nomEntreprise}</a>` : '—'}</dd>
                        <dt class="col-sm-4">Description</dt><dd class="col-sm-8" style="white-space:pre-line">${p.description || '—'}</dd>
                        <dt class="col-sm-4">Créé le</dt><dd class="col-sm-8">${dateHeure(p.dateCreation)}</dd>
                        <dt class="col-sm-4">Dernière modification</dt><dd class="col-sm-8 mb-0">${dateHeure(p.dateModification)}</dd>
                    </dl>
                </div></div>
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-clock-history me-2 text-primary"></i>Derniers mouvements (${nbMouvements})</span>
                        <a href="#/mouvements?produit=${p.id}" class="small fw-semibold">Historique complet <i class="bi bi-arrow-right"></i></a>
                    </div>
                    <div class="table-responsive"><table class="table table-hover">
                        <thead><tr><th>Date</th><th>Type</th><th class="text-end">Qté</th><th class="text-end">Stock</th><th>Motif</th><th>Par</th></tr></thead>
                        <tbody>${mouvements.length ? mouvements.map((m) => html`<tr>
                            <td class="small text-nowrap">${dateHeure(m.dateMouvement)}</td>
                            <td>${typeMouvement(m)}</td>
                            <td class="text-end fw-semibold ${m.entree ? 'text-success' : 'text-primary'}">${m.entree ? '+' : '−'}${m.quantite}</td>
                            <td class="text-end small text-nowrap">${m.stockAvant} → <strong>${m.stockApres}</strong></td>
                            <td class="small">${m.motif}</td>
                            <td class="small text-secondary">${m.utilisateur?.nom}</td>
                        </tr>`) : html`<tr><td colspan="6">${vide('bi-inbox', 'Aucun mouvement pour ce produit.')}</td></tr>`}</tbody>
                    </table></div>
                </div>
            </div>
        </div>`,
    });

    $('[data-statut]', zone).addEventListener('click', async () => {
        const ok = await confirmer({
            titre: p.actif ? 'Désactiver le produit' : 'Réactiver le produit',
            texte: p.actif ? `« ${p.nom} » n'apparaîtra plus dans les listes de saisie. L'historique est conservé.` : `« ${p.nom} » sera de nouveau disponible.`,
            bouton: p.actif ? 'Désactiver' : 'Réactiver',
            classe: p.actif ? 'btn-warning' : 'btn-success',
        });
        if (!ok) return;
        try {
            const r = await api.post(`/produits/${p.id}/statut`);
            session.invaliderReferentiels();
            message(r.message);
            naviguer(`/produits/${p.id}`);
        } catch (erreur) {
            messageErreur(erreur);
        }
    });

    $('[data-supprimer]', zone).addEventListener('click', async () => {
        const ok = await confirmer({
            titre: 'Supprimer le produit',
            texte: `Supprimer « ${p.nom} » ? S'il est lié à des mouvements ou des commandes, il sera seulement désactivé (RG13).`,
            bouton: 'Supprimer',
        });
        if (!ok) return;
        try {
            const r = await api.supprimer(`/produits/${p.id}`);
            session.invaliderReferentiels();
            message(r.message, r.resultat === 'desactive' ? 'warning' : 'success');
            naviguer(r.resultat === 'desactive' ? `/produits/${p.id}` : '/produits');
        } catch (erreur) {
            messageErreur(erreur);
        }
    });
}

export async function pageFormulaireProduit({ params }) {
    const creation = !params.id;
    const [ref, existant] = await Promise.all([
        session.chargerReferentiels(),
        creation ? Promise.resolve(null) : api.get(`/produits/${params.id}`),
    ]);
    const p = existant?.produit || { reference: '', nom: '', description: '', prixAchat: '', prixVente: '', quantite: 0, seuilAlerte: 5 };
    const fournisseurs = ref.fournisseurs.filter((f) => f.actif || f.id === p.fournisseur?.id);

    const zone = afficherPage({
        titre: creation ? 'Ajouter un produit' : `Modifier « ${p.nom} »`,
        filAriane: creation ? [['Produits', '/produits']] : [['Produits', '/produits'], [p.nom, `/produits/${p.id}`]],
        contenu: html`<form id="formulaire" class="card"><div class="card-body p-4">
            ${zoneErreurs()}
            <div class="row">
                ${champ({ nom: 'reference', label: 'Référence', requis: true, valeur: p.reference, col: 'col-md-4', placeholder: 'PC-HP-450G9', aide: 'Unique. Lettres majuscules, chiffres et tirets.', attrs: html`maxlength="50" pattern="[A-Za-z0-9][A-Za-z0-9\\-_.]*" data-majuscules` })}
                ${champ({ nom: 'nom', label: 'Nom du produit', requis: true, valeur: p.nom, col: 'col-md-8', placeholder: 'Ex. : Ordinateur portable HP ProBook 450 G9', attrs: html`maxlength="150"` })}
                ${champ({ nom: 'description', label: 'Description', type: 'textarea', valeur: p.description, attrs: html`maxlength="2000"` })}
                ${champ({ nom: 'categorie', label: 'Catégorie', type: 'select', requis: true, valeur: p.categorie?.id, col: 'col-md-6', videOption: '— Choisir une catégorie —', options: ref.categories.map((c) => ({ valeur: c.id, libelle: c.nom })) })}
                ${champ({ nom: 'fournisseur', label: 'Fournisseur principal', type: 'select', valeur: p.fournisseur?.id, col: 'col-md-6', videOption: '— Aucun —', options: fournisseurs.map((f) => ({ valeur: f.id, libelle: f.nomEntreprise })) })}
                ${champ({ nom: 'prixAchat', label: 'Prix d\'achat (DH)', type: 'number', requis: true, valeur: p.prixAchat, col: 'col-md-3', attrs: html`min="0" step="0.01"` })}
                ${champ({ nom: 'prixVente', label: 'Prix de vente (DH)', type: 'number', requis: true, valeur: p.prixVente, col: 'col-md-3', attrs: html`min="0" step="0.01"` })}
                ${champ({ nom: 'quantite', label: creation ? 'Quantité initiale' : 'Quantité en stock', type: 'number', requis: creation, valeur: p.quantite, col: 'col-md-3', desactive: !creation, aide: creation ? 'Stock de départ du produit.' : 'Modifiable uniquement par une entrée ou une sortie de stock.', attrs: html`min="0" step="1"` })}
                ${champ({ nom: 'seuilAlerte', label: 'Seuil d\'alerte', type: 'number', requis: true, valeur: p.seuilAlerte, col: 'col-md-3', aide: 'Alerte si stock ≤ seuil.', attrs: html`min="0" step="1"` })}
            </div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-end gap-2 p-3">
            <a href="${creation ? '#/produits' : `#/produits/${p.id}`}" class="btn btn-light">Annuler</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>${creation ? 'Ajouter le produit' : 'Enregistrer'}</button>
        </div></form>`,
    });

    $$('[data-majuscules]', zone).forEach((i) => i.addEventListener('input', () => { i.value = i.value.toUpperCase(); }));

    brancherFormulaire($('#formulaire', zone), async (donnees) => {
        const r = creation ? await api.post('/produits', donnees) : await api.put(`/produits/${p.id}`, donnees);
        session.invaliderReferentiels();
        message(r.message);
        naviguer(`/produits/${r.produit.id}`);
    });
}

/* Gestion des catégories — CRUD (4.3). */
import { api } from '../api.js';
import { afficherPage } from '../layout.js';
import { $, entier, html } from '../outils.js';
import { naviguer, recharger } from '../routeur.js';
import { session } from '../session.js';
import { brancherFormulaire, champ, confirmer, message, messageErreur, vide, zoneErreurs } from '../ui.js';

export async function pageCategories({ query }) {
    const { elements } = await api.get('/categories', { q: query.q });

    const zone = afficherPage({
        titre: 'Catégories',
        sousTitre: 'Classement des produits par famille de matériel.',
        actions: html`<a href="#/categories/nouvelle" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nouvelle catégorie</a>`,
        contenu: html`
        <form class="tp-filtres" id="filtres"><div class="row g-2 align-items-end">
            <div class="col-md-9"><label class="form-label small" for="fq">Recherche</label>
                <input type="search" id="fq" name="q" class="form-control" value="${query.q || ''}" placeholder="Nom ou description"></div>
            <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary flex-grow-1"><i class="bi bi-search me-1"></i>Rechercher</button>
                <a href="#/categories" class="btn btn-light" title="Réinitialiser"><i class="bi bi-x-lg"></i></a></div>
        </div></form>
        <div class="card"><div class="table-responsive"><table class="table table-hover">
            <thead><tr><th>Catégorie</th><th>Description</th><th class="text-end">Produits</th><th class="text-end">Unités en stock</th><th class="text-end">Actions</th></tr></thead>
            <tbody>${elements.length ? elements.map((c) => html`<tr>
                <td class="fw-semibold"><a href="#/produits?categorie=${c.id}" class="text-body">${c.nom}</a></td>
                <td class="small text-secondary">${c.description || '—'}</td>
                <td class="text-end">${c.nbProduits}</td>
                <td class="text-end">${entier(c.quantiteTotale)}</td>
                <td class="text-end text-nowrap">
                    <a href="#/categories/${c.id}/modifier" class="btn btn-sm btn-light" title="Modifier"><i class="bi bi-pencil"></i></a>
                    <button class="btn btn-sm btn-light" title="Supprimer" data-supprimer="${c.id}" data-nom="${c.nom}" data-produits="${c.nbProduits}"><i class="bi bi-trash text-danger"></i></button>
                </td>
            </tr>`) : html`<tr><td colspan="5">${vide('bi-tags', 'Aucune catégorie trouvée.', '#/categories/nouvelle', 'Créer une catégorie')}</td></tr>`}</tbody>
        </table></div></div>`,
    });

    $('#filtres', zone).addEventListener('submit', (e) => {
        e.preventDefault();
        naviguer('/categories', { q: e.target.q.value.trim() });
    });

    zone.addEventListener('click', async (e) => {
        const bouton = e.target.closest('[data-supprimer]');
        if (!bouton) return;
        const { supprimer: id, nom, produits } = bouton.dataset;
        const ok = await confirmer({
            titre: 'Supprimer la catégorie',
            texte: Number(produits) > 0
                ? `« ${nom} » contient ${produits} produit(s) : la suppression sera refusée (RG14).`
                : `Supprimer définitivement la catégorie « ${nom} » ?`,
            bouton: 'Supprimer',
        });
        if (!ok) return;
        try {
            const r = await api.supprimer(`/categories/${id}`);
            session.invaliderReferentiels();
            message(r.message);
            recharger();
        } catch (erreur) {
            messageErreur(erreur);
        }
    });
}

export async function pageFormulaireCategorie({ params }) {
    const creation = !params.id;
    const c = creation ? { nom: '', description: '' } : (await api.get(`/categories/${params.id}`)).categorie;

    const zone = afficherPage({
        titre: creation ? 'Nouvelle catégorie' : `Modifier « ${c.nom} »`,
        filAriane: [['Catégories', '/categories']],
        contenu: html`<form id="formulaire" class="card" style="max-width:720px"><div class="card-body p-4">
            ${zoneErreurs()}
            ${champ({ nom: 'nom', label: 'Nom de la catégorie', requis: true, valeur: c.nom, placeholder: 'Ex. : Ordinateurs portables', attrs: html`minlength="2" maxlength="100" autofocus` })}
            ${champ({ nom: 'description', label: 'Description', type: 'textarea', valeur: c.description, lignes: 4, placeholder: 'Décrivez brièvement les produits de cette catégorie', attrs: html`maxlength="1000"` })}
        </div>
        <div class="card-footer bg-white d-flex justify-content-end gap-2 p-3">
            <a href="#/categories" class="btn btn-light">Annuler</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>${creation ? 'Créer la catégorie' : 'Enregistrer'}</button>
        </div></form>`,
    });

    brancherFormulaire($('#formulaire', zone), async (donnees) => {
        const r = creation ? await api.post('/categories', donnees) : await api.put(`/categories/${c.id}`, donnees);
        session.invaliderReferentiels();
        message(r.message);
        naviguer('/categories');
    });
}

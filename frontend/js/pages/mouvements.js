/* Entrées (4.5), sorties (4.6) et historique (4.8) des mouvements de stock. */
import { api } from '../api.js';
import { afficherPage } from '../layout.js';
import { $, aujourdhui, dateHeure, html } from '../outils.js';
import { lien, naviguer } from '../routeur.js';
import { session } from '../session.js';
import { brancherFormulaire, champ, message, pagination, typeMouvement, vide, zoneErreurs } from '../ui.js';

const REGLES = {
    entree: [
        'La quantité doit être un nombre entier strictement positif (RG12).',
        'Le stock du produit augmente de la quantité saisie (RG05).',
        'Le mouvement est enregistré dans l\'historique avec votre nom (RG10, RG11).',
    ],
    sortie: [
        'La quantité doit être un nombre entier strictement positif (RG12).',
        'La quantité ne peut pas dépasser le stock disponible (RG08) : le stock ne devient jamais négatif (RG07).',
        'Une alerte est générée si le stock passe sous le seuil (RG09).',
    ],
};

export async function pageMouvement(type, { query }) {
    const entree = type === 'entree';
    const ref = await session.chargerReferentiels(true);
    const produits = ref.produits.filter((p) => p.actif);
    const fournisseurs = ref.fournisseurs.filter((f) => f.actif);
    const produitInitial = produits.find((p) => String(p.id) === query.produit);

    const zone = afficherPage({
        titre: entree ? 'Entrée de stock' : 'Sortie de stock',
        sousTitre: entree ? 'Réception de marchandises : le stock du produit augmente.' : 'Vente, utilisation interne ou perte : le stock du produit diminue.',
        actions: html`<a href="#/mouvements" class="btn btn-light"><i class="bi bi-clock-history me-1"></i>Historique</a>`,
        contenu: html`<div class="row g-3">
            <div class="col-lg-8">
                <form id="formulaire" class="card">
                    <div class="card-header d-flex align-items-center gap-2">
                        <span class="tp-kpi-icone ${entree ? 'bg-doux-success' : 'bg-doux-primary'}" style="width:34px;height:34px;font-size:1rem"><i class="bi ${entree ? 'bi-box-arrow-in-down' : 'bi-box-arrow-up'}"></i></span>
                        ${entree ? 'Nouvelle entrée' : 'Nouvelle sortie'}
                    </div>
                    <div class="card-body p-4">
                        ${zoneErreurs()}
                        <div class="row">
                            ${champ({ nom: 'produit', label: 'Produit', type: 'select', requis: true, valeur: produitInitial?.id, videOption: '— Choisir un produit —', options: produits.map((p) => ({ valeur: p.id, libelle: `${p.reference} — ${p.nom} (stock : ${p.quantite})` })) })}
                            ${champ({ nom: 'quantite', label: entree ? 'Quantité reçue' : 'Quantité à sortir', type: 'number', requis: true, col: 'col-md-6', placeholder: '0', attrs: html`min="1" step="1" max="100000"` })}
                            ${champ({ nom: 'date', label: entree ? 'Date de réception' : 'Date de sortie', type: 'date', requis: true, valeur: aujourdhui(), col: 'col-md-6', attrs: html`max="${aujourdhui()}"` })}
                            ${entree ? champ({ nom: 'fournisseur', label: 'Fournisseur', type: 'select', valeur: produitInitial?.fournisseurId, col: 'col-md-6', videOption: '— Aucun / non applicable —', options: fournisseurs.map((f) => ({ valeur: f.id, libelle: f.nomEntreprise })) }) : ''}
                            ${champ({ nom: 'motif', label: 'Motif', type: 'select', requis: true, valeur: entree ? ref.motifsEntree[0] : '', col: 'col-md-6', videOption: entree ? null : '— Choisir un motif —', options: (entree ? ref.motifsEntree : ref.motifsSortie).map((m) => ({ valeur: m, libelle: m })) })}
                            ${champ({ nom: 'commentaire', label: 'Commentaire', type: 'textarea', lignes: 2, placeholder: entree ? 'N° de bon de livraison, observations…' : 'N° de facture client, service demandeur…', attrs: html`maxlength="500"` })}
                        </div>
                        <div id="apercuStock" class="tp-apercu-stock mt-2 d-none" aria-live="polite">
                            <div class="row text-center">
                                <div class="col"><div class="small text-secondary">Stock actuel</div><div class="valeur" id="apercuAvant">0</div></div>
                                <div class="col-auto d-flex align-items-center"><i class="bi bi-arrow-right fs-4 text-secondary"></i></div>
                                <div class="col"><div class="small text-secondary">Stock après ${entree ? 'l\'entrée' : 'la sortie'}</div><div class="valeur" id="apercuApres">0</div></div>
                                <div class="col"><div class="small text-secondary">Seuil d'alerte</div><div class="valeur text-secondary" id="apercuSeuil">0</div></div>
                            </div>
                            <div id="apercuMessage" class="small mt-2"></div>
                        </div>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-end gap-2 p-3">
                        <button type="reset" class="btn btn-light">Effacer</button>
                        <button type="submit" class="btn ${entree ? 'btn-success' : 'btn-primary'}"><i class="bi bi-check-lg me-1"></i>${entree ? 'Valider l\'entrée' : 'Valider la sortie'}</button>
                    </div>
                </form>
            </div>
            <div class="col-lg-4">
                <div class="card"><div class="card-header"><i class="bi bi-journal-check me-2 text-primary"></i>Règles appliquées</div>
                    <ul class="list-group list-group-flush small">${REGLES[type].map((r) => html`<li class="list-group-item"><i class="bi bi-check2 text-success me-2"></i>${r}</li>`)}</ul>
                </div>
            </div>
        </div>`,
    });

    const formulaire = $('#formulaire', zone);
    const champProduit = formulaire.elements.produit;
    const champQuantite = formulaire.elements.quantite;
    const champFournisseur = formulaire.elements.fournisseur;

    // Aperçu en direct du stock après le mouvement (contrôle définitif côté serveur).
    const majApercu = () => {
        const p = produits.find((x) => String(x.id) === champProduit.value);
        const apercu = $('#apercuStock', zone);
        if (!p) {
            apercu.classList.add('d-none');
            champQuantite.setCustomValidity('');
            return;
        }
        const qte = parseInt(champQuantite.value, 10) || 0;
        const apres = entree ? p.quantite + qte : p.quantite - qte;
        apercu.classList.remove('d-none');
        $('#apercuAvant', zone).textContent = p.quantite;
        $('#apercuSeuil', zone).textContent = p.seuilAlerte;
        const elApres = $('#apercuApres', zone);
        elApres.textContent = apres;
        elApres.className = `valeur ${apres < 0 ? 'text-danger' : apres <= p.seuilAlerte ? 'text-warning' : 'text-success'}`;
        const msg = $('#apercuMessage', zone);
        if (!entree && qte > p.quantite) {
            champQuantite.setCustomValidity('La quantité dépasse le stock disponible.');
            msg.innerHTML = String(html`<i class="bi bi-x-octagon-fill"></i> Quantité supérieure au stock disponible (${p.quantite}) : la sortie sera refusée.`);
            msg.className = 'small mt-2 text-danger fw-semibold';
        } else if (apres <= p.seuilAlerte && qte > 0) {
            champQuantite.setCustomValidity('');
            msg.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> Après ce mouvement, le produit sera en stock faible.';
            msg.className = 'small mt-2 text-warning fw-semibold';
        } else {
            champQuantite.setCustomValidity('');
            msg.textContent = '';
        }
    };

    champProduit.addEventListener('change', () => {
        const p = produits.find((x) => String(x.id) === champProduit.value);
        if (champFournisseur && p?.fournisseurId && !champFournisseur.value) champFournisseur.value = p.fournisseurId;
        majApercu();
    });
    champQuantite.addEventListener('input', majApercu);
    formulaire.addEventListener('reset', () => setTimeout(majApercu));
    majApercu();

    brancherFormulaire(formulaire, async (donnees) => {
        const r = await api.post(`/mouvements/${type}`, donnees);
        session.invaliderReferentiels();
        message(r.message);
        if (r.avertissement) message(r.avertissement, 'warning');
        naviguer(`/mouvements/${type}`);
    });
}

export async function pageHistorique({ query }) {
    const [donnees, ref] = await Promise.all([api.get('/mouvements', query), session.chargerReferentiels()]);

    const zone = afficherPage({
        titre: 'Historique des mouvements',
        sousTitre: 'Toutes les entrées et sorties de stock enregistrées (RG10, RG11).',
        actions: html`<a href="#/rapports" class="btn btn-light"><i class="bi bi-file-earmark-excel me-1 text-success"></i>Exporter</a>`,
        contenu: html`
        ${donnees.avertissement ? html`<div class="alert alert-warning">${donnees.avertissement}</div>` : ''}
        <form class="tp-filtres" id="filtres"><div class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label small" for="fp">Produit</label>
                <select id="fp" name="produit" class="form-select"><option value="">Tous les produits</option>
                ${ref.produits.map((p) => html`<option value="${p.id}" ${String(p.id) === query.produit ? 'selected' : ''}>${p.nom}</option>`)}</select></div>
            <div class="col-md-2"><label class="form-label small" for="ft">Type</label>
                <select id="ft" name="type" class="form-select"><option value="">Tous</option>
                    <option value="entree" ${query.type === 'entree' ? 'selected' : ''}>Entrées</option>
                    <option value="sortie" ${query.type === 'sortie' ? 'selected' : ''}>Sorties</option></select></div>
            <div class="col-md-2"><label class="form-label small" for="fu">Utilisateur</label>
                <select id="fu" name="utilisateur" class="form-select"><option value="">Tous</option>
                ${ref.utilisateurs.map((u) => html`<option value="${u.id}" ${String(u.id) === query.utilisateur ? 'selected' : ''}>${u.nom}</option>`)}</select></div>
            <div class="col-md-2"><label class="form-label small" for="fd">Du</label><input type="date" id="fd" name="debut" class="form-control" value="${query.debut || ''}"></div>
            <div class="col-md-2"><label class="form-label small" for="ff">Au</label><input type="date" id="ff" name="fin" class="form-control" value="${query.fin || ''}"></div>
            <div class="col-md-1 d-flex gap-1"><button class="btn btn-primary flex-grow-1" title="Filtrer"><i class="bi bi-funnel"></i></button>
                <a href="#/mouvements" class="btn btn-light" title="Réinitialiser"><i class="bi bi-x-lg"></i></a></div>
        </div></form>
        <div class="card">
            <div class="table-responsive"><table class="table table-hover">
                <thead><tr><th>Date</th><th>Produit</th><th>Type</th><th class="text-end">Quantité</th><th class="text-end">Stock avant → après</th><th>Motif</th><th>Fournisseur</th><th>Utilisateur</th></tr></thead>
                <tbody>${donnees.elements.length ? donnees.elements.map((m) => html`<tr>
                    <td class="small text-nowrap">${dateHeure(m.dateMouvement)}</td>
                    <td><a href="#/produits/${m.produit.id}" class="fw-semibold text-body">${m.produit.nom}</a><div><span class="tp-ref">${m.produit.reference}</span></div></td>
                    <td>${typeMouvement(m)}</td>
                    <td class="text-end fw-semibold ${m.entree ? 'text-success' : 'text-primary'}">${m.entree ? '+' : '−'}${m.quantite}</td>
                    <td class="text-end text-nowrap">${m.stockAvant} → <strong>${m.stockApres}</strong></td>
                    <td class="small">${m.motif}${m.commande ? html`<div><a href="#/commandes/${m.commande.id}" class="small">${m.commande.reference}</a></div>` : ''}${m.commentaire ? html`<div class="text-secondary">${m.commentaire}</div>` : ''}</td>
                    <td class="small">${m.fournisseur?.nomEntreprise || '—'}</td>
                    <td class="small text-secondary text-nowrap">${m.utilisateur?.nom}</td>
                </tr>`) : html`<tr><td colspan="8">${vide('bi-clock-history', 'Aucun mouvement ne correspond à ces critères.')}</td></tr>`}</tbody>
            </table></div>
            ${pagination(donnees.pagination, (page) => lien('/mouvements', { ...query, page }))}
        </div>`,
    });

    $('#filtres', zone).addEventListener('submit', (e) => {
        e.preventDefault();
        const f = e.target;
        naviguer('/mouvements', { produit: f.produit.value, type: f.type.value, utilisateur: f.utilisateur.value, debut: f.debut.value, fin: f.fin.value });
    });
}

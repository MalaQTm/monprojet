/* Tableau de bord (4.9) et alertes de stock (4.7). */
import { api } from '../api.js';
import { afficherPage } from '../layout.js';
import { $, dateCourte, dh, entier, html, tronquer } from '../outils.js';
import { session } from '../session.js';
import { badge, etatStock, typeMouvement, vide } from '../ui.js';

const COULEURS_GRAPHIQUE = ['#2563eb', '#7c3aed', '#0891b2', '#16a34a', '#d97706', '#dc2626', '#db2777', '#64748b'];

function carteKpi(lien, icone, fond, valeur, libelle, classeValeur = '', classeCarte = '') {
    return html`<div class="col-sm-6 col-xl-3"><a href="${lien}"><div class="card tp-kpi ${classeCarte}"><div class="card-body">
        <div class="tp-kpi-icone ${fond}"><i class="bi ${icone}"></i></div>
        <div><div class="tp-kpi-valeur ${classeValeur}">${valeur}</div><div class="tp-kpi-libelle">${libelle}</div></div>
    </div></div></a></div>`;
}

function maintenant() {
    const d = new Date();
    return `${d.toLocaleDateString('fr-FR')} à ${d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })}`;
}

export async function pageTableauDeBord() {
    const d = await api.get('/tableau-de-bord');
    const i = d.indicateurs;
    const prenom = session.utilisateur.nom.split(' ')[0];

    const zone = afficherPage({
        titre: 'Tableau de bord',
        sousTitre: `Bonjour ${prenom}, voici la situation du stock au ${maintenant()}.`,
        actions: html`<a href="#/mouvements/entree" class="btn btn-success"><i class="bi bi-box-arrow-in-down me-1"></i> Entrée</a>
            <a href="#/mouvements/sortie" class="btn btn-primary"><i class="bi bi-box-arrow-up me-1"></i> Sortie</a>`,
        contenu: html`
        <div class="row g-3 mb-4">
            ${carteKpi('#/produits', 'bi-laptop', 'bg-doux-primary', i.produits, 'Produits actifs')}
            ${carteKpi('#/categories', 'bi-tags', 'bg-doux-violet', i.categories, 'Catégories')}
            ${carteKpi('#/fournisseurs', 'bi-truck', 'bg-doux-info', i.fournisseurs, 'Fournisseurs actifs')}
            ${carteKpi('#/alertes', 'bi-exclamation-triangle', i.alertes > 0 ? 'bg-doux-danger' : 'bg-doux-success', i.alertes,
                html`Produits en stock faible${i.ruptures ? html` · <span class="text-danger fw-semibold">${i.ruptures} en rupture</span>` : ''}`,
                i.alertes > 0 ? 'text-danger' : '', i.alertes > 0 ? 'border-danger-subtle' : '')}
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3"><div class="card"><div class="card-body py-3">
                <div class="tp-kpi-libelle">Valeur du stock (prix d'achat)</div>
                <div class="fs-5 fw-bold">${dh(i.valeurStock)}</div>
            </div></div></div>
            <div class="col-6 col-xl-3"><div class="card"><div class="card-body py-3">
                <div class="tp-kpi-libelle">Unités en stock</div>
                <div class="fs-5 fw-bold">${entier(i.quantiteTotale)}</div>
            </div></div></div>
            <div class="col-6 col-xl-3"><div class="card"><div class="card-body py-3">
                <div class="tp-kpi-libelle">Ce mois-ci</div>
                <div class="fs-6 fw-bold"><span class="text-success"><i class="bi bi-arrow-down-left"></i> ${i.totauxMois.entrees}</span> <span class="text-secondary fw-normal">entrées</span> · <span class="text-primary"><i class="bi bi-arrow-up-right"></i> ${i.totauxMois.sorties}</span> <span class="text-secondary fw-normal">sorties</span></div>
            </div></div></div>
            <div class="col-6 col-xl-3"><a href="#/commandes?statut=expediee"><div class="card"><div class="card-body py-3">
                <div class="tp-kpi-libelle">Commandes fournisseurs</div>
                <div class="fs-6 fw-bold text-body">${i.commandesEnCours} en cours · <span class="${i.commandesAReceptionner ? 'text-warning' : ''}">${i.commandesAReceptionner} à réceptionner</span></div>
            </div></div></a></div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-xl-8"><div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-bar-chart me-2 text-primary"></i>Mouvements des 14 derniers jours (unités)</span>
                    ${badge(`${i.mouvementsJour} mouvement(s) aujourd'hui`, 'secondary')}
                </div>
                <div class="card-body"><div style="height:280px"><canvas id="graphiqueMouvements" aria-label="Graphique des entrées et sorties"></canvas></div></div>
            </div></div>
            <div class="col-xl-4"><div class="card h-100">
                <div class="card-header"><i class="bi bi-pie-chart me-2 text-primary"></i>Stock par catégorie</div>
                <div class="card-body"><div style="height:280px"><canvas id="graphiqueCategories" aria-label="Répartition du stock par catégorie"></canvas></div></div>
            </div></div>
        </div>

        <div class="row g-3">
            <div class="col-xl-7"><div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-clock-history me-2 text-primary"></i>Derniers mouvements</span>
                    <a href="#/mouvements" class="small fw-semibold">Tout l'historique <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="table-responsive"><table class="table table-hover">
                    <thead><tr><th>Date</th><th>Produit</th><th>Type</th><th class="text-end">Qté</th><th>Par</th></tr></thead>
                    <tbody>${d.derniersMouvements.length ? d.derniersMouvements.map((m) => html`<tr>
                        <td class="text-nowrap small">${dateCourte(m.dateMouvement)}</td>
                        <td><a href="#/produits/${m.produit.id}" class="fw-semibold text-body">${tronquer(m.produit.nom, 38)}</a></td>
                        <td>${typeMouvement(m)}</td>
                        <td class="text-end fw-semibold ${m.entree ? 'text-success' : 'text-primary'}">${m.entree ? '+' : '−'}${m.quantite}</td>
                        <td class="small text-secondary text-nowrap">${m.utilisateur?.nom}</td>
                    </tr>`) : html`<tr><td colspan="5">${vide('bi-inbox', 'Aucun mouvement enregistré.')}</td></tr>`}</tbody>
                </table></div>
            </div></div>
            <div class="col-xl-5"><div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-exclamation-triangle me-2 text-danger"></i>Produits à réapprovisionner</span>
                    <a href="#/alertes" class="small fw-semibold">Toutes les alertes <i class="bi bi-arrow-right"></i></a>
                </div>
                <ul class="list-group list-group-flush">${d.produitsAlerte.length ? d.produitsAlerte.map((p) => html`
                    <li class="list-group-item d-flex align-items-center gap-3 py-3">
                        <div class="flex-grow-1 min-w-0">
                            <a href="#/produits/${p.id}" class="fw-semibold text-body d-block text-truncate">${p.nom}</a>
                            <div class="small text-secondary">Stock <strong class="${p.enRupture ? 'text-danger' : 'text-warning'}">${p.quantite}</strong> / seuil ${p.seuilAlerte}</div>
                        </div>
                        <a href="#/mouvements/entree?produit=${p.id}" class="btn btn-sm btn-outline-success text-nowrap"><i class="bi bi-plus-lg"></i> Entrée</a>
                    </li>`) : html`<li class="list-group-item">${vide('bi-emoji-smile', 'Aucun produit en stock faible. Tout est en ordre !')}</li>`}
                </ul>
            </div></div>
        </div>`,
    });

    if (typeof Chart === 'undefined') return;
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = '#64748b';
    const s = d.statistiquesQuotidiennes;
    new Chart($('#graphiqueMouvements', zone), {
        type: 'bar',
        data: {
            labels: s.labels,
            datasets: [
                { label: 'Entrées', data: s.entrees, backgroundColor: '#22c55e', borderRadius: 6, maxBarThickness: 18 },
                { label: 'Sorties', data: s.sorties, backgroundColor: '#3b82f6', borderRadius: 6, maxBarThickness: 18 },
            ],
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } },
            scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } } },
        },
    });
    new Chart($('#graphiqueCategories', zone), {
        type: 'doughnut',
        data: {
            labels: d.stockParCategorie.map((x) => x.categorie),
            datasets: [{ data: d.stockParCategorie.map((x) => x.quantite), backgroundColor: COULEURS_GRAPHIQUE, borderWidth: 2, borderColor: '#fff' }],
        },
        options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'right', labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } } } } },
    });
}

export async function pageAlertes() {
    const d = await api.get('/alertes');
    afficherPage({
        titre: 'Alertes de stock',
        sousTitre: 'Produits actifs dont la quantité est inférieure ou égale au seuil d\'alerte (RG09).',
        actions: html`<a href="#/commandes/nouvelle" class="btn btn-primary"><i class="bi bi-cart-plus me-1"></i> Passer une commande</a>`,
        contenu: html`
        ${d.elements.length ? html`<div class="alert alert-warning d-flex gap-2"><i class="bi bi-exclamation-triangle-fill mt-1"></i>
            <div><strong>${d.elements.length} produit(s)</strong> à réapprovisionner${d.ruptures ? html`, dont <strong>${d.ruptures} en rupture</strong>` : ''}.</div></div>` : ''}
        <div class="card"><div class="table-responsive"><table class="table table-hover">
            <thead><tr><th>Produit</th><th>Catégorie</th><th>Fournisseur</th><th class="text-end">Quantité actuelle</th><th class="text-end">Seuil minimum</th><th class="text-end">Manque</th><th>Niveau</th><th class="text-end">Action</th></tr></thead>
            <tbody>${d.elements.length ? d.elements.map((p) => html`<tr>
                <td><a href="#/produits/${p.id}" class="fw-semibold text-body">${p.nom}</a><div><span class="tp-ref">${p.reference}</span></div></td>
                <td>${p.categorie?.nom}</td>
                <td class="small">${p.fournisseur ? p.fournisseur.nomEntreprise : html`<span class="text-secondary">—</span>`}</td>
                <td class="text-end fw-bold ${p.enRupture ? 'text-danger' : 'text-warning'}">${p.quantite}</td>
                <td class="text-end">${p.seuilAlerte}</td>
                <td class="text-end text-secondary">${Math.max(p.seuilAlerte - p.quantite + 1, 1)}</td>
                <td>${etatStock(p)}</td>
                <td class="text-end text-nowrap">
                    <a href="#/mouvements/entree?produit=${p.id}" class="btn btn-sm btn-outline-success"><i class="bi bi-plus-lg"></i> Entrée</a>
                    ${p.fournisseur ? html`<a href="#/commandes/nouvelle?fournisseur=${p.fournisseur.id}&produit=${p.id}" class="btn btn-sm btn-outline-primary"><i class="bi bi-cart-plus"></i> Commander</a>` : ''}
                </td>
            </tr>`) : html`<tr><td colspan="8">${vide('bi-emoji-smile', 'Aucun produit en stock faible : tous les niveaux sont au-dessus des seuils.')}</td></tr>`}</tbody>
        </table></div></div>`,
    });
}

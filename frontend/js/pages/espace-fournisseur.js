/* Espace fournisseur (section 3) : commandes reçues, expédition, factures, paiements, profil. */
import { api } from '../api.js';
import { afficherPage } from '../layout.js';
import { $, aujourdhui, date, dateHeure, dh, html } from '../outils.js';
import { lien, naviguer } from '../routeur.js';
import { session } from '../session.js';
import {
    badge, brancherFormulaire, champ, confirmer, message, messageErreur, pagination, statutCommande, vide, zoneErreurs,
} from '../ui.js';
import { carteLivraison, detailCommande, etapesCommande, ongletsStatut, tableauPaiements } from './commandes.js';
import { champsFournisseur } from './fournisseurs.js';
import { brancherMotDePasse, formulaireMotDePasse } from './profil.js';

function tableauCommandes(commandes) {
    return html`<div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Référence</th><th>Date</th><th class="text-end">Articles</th><th class="text-end">Montant HT</th><th>Livraison prévue</th><th>Statut</th></tr></thead>
        <tbody>${commandes.length ? commandes.map((c) => html`<tr>
            <td><a href="#/espace-fournisseur/commandes/${c.id}" class="fw-semibold">${c.reference}</a></td>
            <td class="small">${date(c.dateCommande)}</td>
            <td class="text-end">${c.nombreArticles}</td>
            <td class="text-end text-nowrap">${dh(c.montantTotal)}</td>
            <td class="small">${c.datePrevue ? date(c.datePrevue) : '—'}</td>
            <td>${statutCommande(c)}</td>
        </tr>`) : html`<tr><td colspan="6">${vide('bi-cart', 'Aucune commande.')}</td></tr>`}</tbody>
    </table></div>`;
}

export async function pageEspaceFournisseur() {
    const d = await api.get('/espace-fournisseur');
    const c = d.compteurs;
    const aTraiter = (c.en_attente || 0) + (c.confirmee || 0) + (c.en_preparation || 0);

    afficherPage({
        titre: `Bienvenue, ${d.fournisseur.nomEntreprise}`,
        sousTitre: 'Suivez les commandes de TechnoPlus, vos factures et vos paiements.',
        contenu: html`
        <div class="row g-3 mb-4">
            ${[
                ['#/espace-fournisseur/commandes?statut=en_attente', 'bi-inbox', 'bg-doux-warning', c.en_attente || 0, 'Nouvelles commandes'],
                ['#/espace-fournisseur/commandes', 'bi-hourglass-split', 'bg-doux-primary', aTraiter, 'Commandes à traiter'],
                ['#/espace-fournisseur/factures', 'bi-receipt', 'bg-doux-danger', dh(d.totalImpaye), 'Reste à encaisser'],
                ['#/espace-fournisseur/paiements', 'bi-cash-coin', 'bg-doux-success', dh(d.totalPaye), 'Total encaissé'],
            ].map(([lienCarte, icone, fond, valeur, libelle]) => html`<div class="col-sm-6 col-xl-3"><a href="${lienCarte}"><div class="card tp-kpi"><div class="card-body">
                <div class="tp-kpi-icone ${fond}"><i class="bi ${icone}"></i></div>
                <div><div class="tp-kpi-valeur" style="font-size:1.25rem">${valeur}</div><div class="tp-kpi-libelle">${libelle}</div></div>
            </div></div></a></div>`)}
        </div>
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-cart3 me-2 text-primary"></i>Dernières commandes reçues</span>
                <a href="#/espace-fournisseur/commandes" class="small fw-semibold">Toutes les commandes <i class="bi bi-arrow-right"></i></a>
            </div>
            ${tableauCommandes(d.dernieresCommandes)}
        </div>`,
    });
}

export async function pageCommandesFournisseur({ query }) {
    const d = await api.get('/espace-fournisseur/commandes', query);
    afficherPage({
        titre: 'Mes commandes',
        sousTitre: 'Commandes que TechnoPlus vous a adressées.',
        contenu: html`
        ${ongletsStatut(d.compteurs, query.statut, '/espace-fournisseur/commandes')}
        <div class="card">${tableauCommandes(d.elements)}${pagination(d.pagination, (page) => lien('/espace-fournisseur/commandes', { ...query, page }))}</div>`,
    });
}

export async function pageCommandeFournisseur({ params }) {
    const { commande: c } = await api.get(`/espace-fournisseur/commandes/${params.id}`);
    const base = `/espace-fournisseur/commandes/${c.id}`;
    const statut = c.statut;

    const zone = afficherPage({
        titre: `Commande ${c.reference}`,
        filAriane: [['Mes commandes', '/espace-fournisseur/commandes']],
        sousTitre: html`${statutCommande(c)} · Reçue le ${dateHeure(c.dateCommande)}`,
        actions: html`
            ${statut === 'en_attente' ? html`<button class="btn btn-success" data-action="confirmer"><i class="bi bi-hand-thumbs-up me-1"></i>Confirmer</button>` : ''}
            ${statut === 'confirmee' ? html`<button class="btn btn-primary" data-action="preparer"><i class="bi bi-box-seam me-1"></i>Passer en préparation</button>` : ''}
            ${statut === 'en_attente' ? html`<button class="btn btn-outline-danger" data-action="refuser"><i class="bi bi-x-circle me-1"></i>Refuser</button>` : ''}
            <button type="button" class="btn btn-light" data-imprimer><i class="bi bi-printer me-1"></i>Imprimer</button>`,
        contenu: html`
        <div class="card mb-3"><div class="card-body pb-1">${etapesCommande(c)}</div></div>
        <div class="row g-3">
            <div class="col-lg-8">
                ${detailCommande(c)}
                ${statut === 'confirmee' || statut === 'en_preparation' ? html`<form id="formulaireExpedition" class="card mb-3">
                    <div class="card-header"><i class="bi bi-truck me-2 text-primary"></i>Confirmer l'expédition</div>
                    <div class="card-body">
                        ${zoneErreurs()}
                        <div class="row">
                            ${champ({ nom: 'datePrevue', label: 'Date de livraison prévue', type: 'date', requis: true, valeur: aujourdhui(2), col: 'col-md-5', attrs: html`min="${aujourdhui()}"` })}
                            ${champ({ nom: 'commentaire', label: 'Commentaire (transporteur, n° de suivi…)', col: 'col-md-7', attrs: html`maxlength="500"` })}
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-send-check me-1"></i>Confirmer l'expédition</button>
                    </div>
                </form>` : ''}
                ${c.facture ? html`<div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-receipt me-2 text-primary"></i>Facture ${c.facture.numeroFacture}</span>${badge(c.facture.statutLibelle, c.facture.statutCouleur)}
                    </div>
                    <div class="card-body">
                        <div class="row text-center g-3 mb-3">
                            <div class="col-4"><div class="small text-secondary">Montant TTC</div><div class="fw-bold">${dh(c.facture.montantTtc)}</div></div>
                            <div class="col-4"><div class="small text-secondary">Encaissé</div><div class="fw-bold text-success">${dh(c.montantPaye)}</div></div>
                            <div class="col-4"><div class="small text-secondary">Reste dû</div><div class="fw-bold ${c.resteAPayer > 0 ? 'text-danger' : ''}">${dh(c.resteAPayer)}</div></div>
                        </div>
                        ${tableauPaiements(c.paiements)}
                    </div>
                </div>` : ''}
            </div>
            <div class="col-lg-4">
                ${carteLivraison(c)}
                ${c.commentaire ? html`<div class="card"><div class="card-header">Message de TechnoPlus</div><div class="card-body small" style="white-space:pre-line">${c.commentaire}</div></div>` : ''}
            </div>
        </div>`,
    });

    $('[data-imprimer]', zone).addEventListener('click', () => window.print());

    zone.addEventListener('click', async (e) => {
        const bouton = e.target.closest('[data-action]');
        if (!bouton) return;
        const action = bouton.dataset.action;
        const textes = {
            confirmer: { titre: 'Confirmer la commande', texte: `Confirmer la commande ${c.reference} ? TechnoPlus sera informé.`, bouton: 'Confirmer', classe: 'btn-success' },
            preparer: { titre: 'Préparer la commande', texte: 'Indiquer que la commande est en cours de préparation ?', bouton: 'Passer en préparation', classe: 'btn-primary' },
            refuser: { titre: 'Refuser la commande', texte: `Refuser la commande ${c.reference} ? Cette action est définitive.`, bouton: 'Refuser', classe: 'btn-danger', motif: true },
        };
        const ok = await confirmer(textes[action]);
        if (!ok) return;
        try {
            const r = await api.post(`/espace-fournisseur/commandes/${c.id}/${action}`, action === 'refuser' ? { motif: ok.motif } : {});
            message(r.message);
            naviguer(base);
        } catch (erreur) {
            messageErreur(erreur);
        }
    });

    const formulaireExpedition = $('#formulaireExpedition', zone);
    if (formulaireExpedition) {
        brancherFormulaire(formulaireExpedition, async (donnees) => {
            const r = await api.post(`/espace-fournisseur/commandes/${c.id}/expedier`, donnees);
            message(r.message);
            naviguer(base);
        });
    }
}

export async function pageFacturesFournisseur() {
    const d = await api.get('/espace-fournisseur/factures');
    afficherPage({
        titre: 'Factures',
        sousTitre: html`Factures générées à la réception de vos livraisons · Reste à encaisser : <strong>${dh(d.totalImpaye)}</strong>`,
        contenu: html`<div class="card"><div class="table-responsive"><table class="table table-hover">
            <thead><tr><th>N° facture</th><th>Date</th><th>Commande</th><th class="text-end">HT</th><th class="text-end">TVA</th><th class="text-end">TTC</th><th class="text-end">Reste dû</th><th>Statut</th></tr></thead>
            <tbody>${d.elements.length ? d.elements.map((f) => html`<tr>
                <td class="fw-semibold">${f.numeroFacture}</td><td class="small">${date(f.dateFacture)}</td>
                <td>${f.commande ? html`<a href="#/espace-fournisseur/commandes/${f.commande.id}">${f.commande.reference}</a>` : '—'}</td>
                <td class="text-end text-nowrap">${dh(f.montantHt)}</td><td class="text-end text-nowrap">${dh(f.tva)}</td>
                <td class="text-end text-nowrap fw-semibold">${dh(f.montantTtc)}</td>
                <td class="text-end text-nowrap ${f.commande?.resteAPayer > 0 ? 'text-danger' : ''}">${dh(f.commande?.resteAPayer)}</td>
                <td>${badge(f.statutLibelle, f.statutCouleur)}</td>
            </tr>`) : html`<tr><td colspan="8">${vide('bi-receipt', 'Aucune facture pour le moment.')}</td></tr>`}</tbody>
        </table></div></div>`,
    });
}

export async function pagePaiementsFournisseur() {
    const d = await api.get('/espace-fournisseur/paiements');
    afficherPage({
        titre: 'Paiements',
        sousTitre: html`Règlements reçus de TechnoPlus · Total encaissé : <strong>${dh(d.totalPaye)}</strong>`,
        contenu: html`<div class="card"><div class="table-responsive"><table class="table table-hover">
            <thead><tr><th>Date</th><th>Commande</th><th>Mode</th><th>Référence</th><th class="text-end">Montant</th><th>Statut</th></tr></thead>
            <tbody>${d.elements.length ? d.elements.map((p) => html`<tr>
                <td class="small">${date(p.datePaiement)}</td>
                <td>${p.commande ? html`<a href="#/espace-fournisseur/commandes/${p.commande.id}">${p.commande.reference}</a>` : '—'}</td>
                <td>${p.modeLibelle}</td><td class="small">${p.referenceOperation || '—'}</td>
                <td class="text-end fw-semibold text-nowrap">${dh(p.montant)}</td><td>${badge(p.statutLibelle, 'success')}</td>
            </tr>`) : html`<tr><td colspan="6">${vide('bi-cash-coin', 'Aucun paiement reçu pour le moment.')}</td></tr>`}</tbody>
        </table></div></div>`,
    });
}

export async function pageProfilFournisseur() {
    const { fournisseur: f } = await api.get('/espace-fournisseur/profil');
    const u = session.utilisateur;
    const zone = afficherPage({
        titre: 'Mon profil',
        sousTitre: `Compte de ${u.nom} (${u.email})`,
        contenu: html`<div class="row g-3">
            <div class="col-lg-7"><form id="formulaireProfil" class="card">
                <div class="card-header"><i class="bi bi-building me-2 text-primary"></i>Coordonnées de l'entreprise</div>
                <div class="card-body p-4">${zoneErreurs()}${champsFournisseur(f, { nomModifiable: false })}</div>
                <div class="card-footer bg-white d-flex justify-content-end p-3"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Enregistrer</button></div>
            </form></div>
            <div class="col-lg-5">${formulaireMotDePasse()}</div>
        </div>`,
    });

    brancherFormulaire($('#formulaireProfil', zone), async (donnees) => {
        const r = await api.put('/espace-fournisseur/profil', donnees);
        message(r.message);
        naviguer('/espace-fournisseur/profil');
    });
    brancherMotDePasse(zone);
}

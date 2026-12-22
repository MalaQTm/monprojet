/* Commandes fournisseurs côté TechnoPlus : création, suivi, réception et paiements. */
import { api } from '../api.js';
import { afficherPage } from '../layout.js';
import { $, $$, aujourdhui, date, dateHeure, dh, html } from '../outils.js';
import { lien, naviguer } from '../routeur.js';
import { session } from '../session.js';
import {
    badge, brancherFormulaire, champ, confirmer, message, messageErreur, pagination, statutCommande, vide, zoneErreurs,
} from '../ui.js';

const ORDRE = ['en_attente', 'confirmee', 'en_preparation', 'expediee', 'livree'];
const ETAPES = {
    en_attente: ['Envoyée', 'bi-send'],
    confirmee: ['Confirmée', 'bi-hand-thumbs-up'],
    en_preparation: ['Préparation', 'bi-box-seam'],
    expediee: ['Expédiée', 'bi-truck'],
    livree: ['Réceptionnée', 'bi-check2-all'],
};

/** Chronologie d'une commande (partagée avec l'espace fournisseur). */
export function etapesCommande(c) {
    if (c.statut === 'annulee') {
        return html`<div class="alert alert-danger mb-3 d-flex gap-2"><i class="bi bi-x-octagon-fill mt-1"></i><div><strong>Commande annulée.</strong>${c.livraison?.commentaire ? ` Motif : ${c.livraison.commentaire}` : ''}</div></div>`;
    }
    const position = ORDRE.indexOf(c.statut);
    return html`<div class="tp-etapes">${ORDRE.map((s, i) => {
        const etat = i < position || c.statut === 'livree' ? 'faite' : i === position ? 'courante' : '';
        return html`<div class="tp-etape ${etat}"><div class="point"><i class="bi ${ETAPES[s][1]}"></i></div>${ETAPES[s][0]}</div>`;
    })}</div>`;
}

/** Lignes et totaux HT / TVA / TTC. */
export function detailCommande(c) {
    const taux = (c.tauxTva ?? 20) / 100;
    return html`<div class="card mb-3">
        <div class="card-header"><i class="bi bi-list-ul me-2 text-primary"></i>Produits commandés</div>
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Référence</th><th>Produit</th><th class="text-end">Quantité</th><th class="text-end">Prix unitaire HT</th><th class="text-end">Sous-total HT</th></tr></thead>
            <tbody>${c.lignes.map((l) => html`<tr>
                <td><span class="tp-ref">${l.produit.reference}</span></td><td>${l.produit.nom}</td>
                <td class="text-end">${l.quantite}</td><td class="text-end text-nowrap">${dh(l.prixUnitaire)}</td>
                <td class="text-end text-nowrap fw-semibold">${dh(l.sousTotal)}</td>
            </tr>`)}</tbody>
            <tfoot>
                <tr><td colspan="4" class="text-end text-secondary border-0">Total HT</td><td class="text-end fw-bold border-0 text-nowrap">${dh(c.montantTotal)}</td></tr>
                <tr><td colspan="4" class="text-end text-secondary border-0">TVA ${c.tauxTva ?? 20} %</td><td class="text-end border-0 text-nowrap">${dh(c.montantTotal * taux)}</td></tr>
                <tr><td colspan="4" class="text-end fw-semibold">Total TTC</td><td class="text-end fw-bold fs-6 text-primary text-nowrap">${dh(c.montantTotal * (1 + taux))}</td></tr>
            </tfoot>
        </table></div>
    </div>`;
}

export function carteLivraison(c) {
    const l = c.livraison;
    return html`<div class="card mb-3"><div class="card-header">Livraison</div><div class="card-body">
        <dl class="tp-dl mb-0">
            <dt>Statut</dt><dd>${l ? l.statutLibelle : '—'}</dd>
            <dt>Date prévue</dt><dd>${l?.datePrevue ? date(l.datePrevue) : 'Non communiquée'}</dd>
            <dt>Réceptionnée le</dt><dd>${l?.dateLivraison ? dateHeure(l.dateLivraison) : '—'}</dd>
            ${l?.commentaire ? html`<dt>Commentaire</dt><dd class="fw-normal">${l.commentaire}</dd>` : ''}
        </dl>
    </div></div>`;
}

export function tableauPaiements(paiements) {
    if (!paiements.length) return '';
    return html`<table class="table table-sm mb-3">
        <thead><tr><th>Date</th><th>Mode</th><th>Référence</th><th class="text-end">Montant</th></tr></thead>
        <tbody>${paiements.map((p) => html`<tr><td>${date(p.datePaiement)}</td><td>${p.modeLibelle}</td><td class="small">${p.referenceOperation || '—'}</td><td class="text-end fw-semibold">${dh(p.montant)}</td></tr>`)}</tbody>
    </table>`;
}

function ongletsStatut(compteurs, statutActif, chemin, query = {}) {
    const total = Object.values(compteurs).reduce((a, b) => a + b, 0);
    const onglets = [['', 'Toutes', total], ...Object.entries(session.referentiels?.statutsCommande || {
        en_attente: 'En attente', confirmee: 'Confirmée', en_preparation: 'En préparation', expediee: 'Expédiée', livree: 'Livrée', annulee: 'Annulée',
    }).map(([code, libelle]) => [code, libelle, compteurs[code] || 0])];
    return html`<ul class="nav tp-onglets-statut gap-1 mb-3 flex-wrap">${onglets.map(([code, libelle, n]) => html`<li class="nav-item">
        <a class="nav-link ${code === (statutActif || '') ? 'active' : ''}" href="${lien(chemin, { ...query, statut: code, page: 1 })}">${libelle} <span class="badge rounded-pill ${code === (statutActif || '') ? 'bg-light text-primary' : 'bg-secondary-subtle text-secondary'}">${n}</span></a>
    </li>`)}</ul>`;
}
export { ongletsStatut };

export async function pageCommandes({ query }) {
    const [donnees, ref] = await Promise.all([api.get('/commandes', query), session.chargerReferentiels()]);
    const admin = session.utilisateur?.role === 'administrateur';

    const zone = afficherPage({
        titre: 'Commandes fournisseurs',
        sousTitre: 'Suivi des commandes, réceptions et paiements.',
        actions: html`<a href="#/commandes/nouvelle" class="btn btn-primary"><i class="bi bi-cart-plus me-1"></i> Nouvelle commande</a>`,
        contenu: html`
        ${ongletsStatut(donnees.compteurs, query.statut, '/commandes', { fournisseur: query.fournisseur, q: query.q })}
        <form class="tp-filtres" id="filtres"><div class="row g-2 align-items-end">
            <div class="col-md-5"><label class="form-label small" for="fq">Référence</label>
                <input type="search" id="fq" name="q" class="form-control" value="${query.q || ''}" placeholder="CMD-2026-…"></div>
            <div class="col-md-4"><label class="form-label small" for="ff">Fournisseur</label>
                <select id="ff" name="fournisseur" class="form-select"><option value="">Tous les fournisseurs</option>
                ${ref.fournisseurs.map((f) => html`<option value="${f.id}" ${String(f.id) === query.fournisseur ? 'selected' : ''}>${f.nomEntreprise}</option>`)}</select></div>
            <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filtrer</button>
                <a href="#/commandes" class="btn btn-light" title="Réinitialiser"><i class="bi bi-x-lg"></i></a></div>
        </div></form>
        <div class="card">
            <div class="table-responsive"><table class="table table-hover">
                <thead><tr><th>Référence</th><th>Date</th><th>Fournisseur</th><th class="text-end">Articles</th><th class="text-end">Montant HT</th><th>Livraison prévue</th><th>Statut</th>${admin ? html`<th class="text-end">E-mail</th>` : ''}</tr></thead>
                <tbody>${donnees.elements.length ? donnees.elements.map((c) => html`<tr>
                    <td><a href="#/commandes/${c.id}" class="fw-semibold">${c.reference}</a></td>
                    <td class="small text-nowrap">${date(c.dateCommande)}</td>
                    <td>${c.fournisseur?.nomEntreprise}</td>
                    <td class="text-end">${c.nombreArticles}</td>
                    <td class="text-end text-nowrap">${dh(c.montantTotal)}</td>
                    <td class="small">${c.datePrevue ? date(c.datePrevue) : '—'}</td>
                    <td>${statutCommande(c)}</td>
                    ${admin ? html`<td class="text-end">${c.actions?.relancable ? html`<a href="#/commandes/${c.id}" class="btn btn-sm ${c.actions.enRetard ? 'btn-warning' : 'btn-outline-primary'} text-nowrap" title="Envoyer un e-mail au fournisseur"><i class="bi bi-envelope me-1"></i>E-mail</a>` : ''}</td>` : ''}
                </tr>`) : html`<tr><td colspan="${admin ? 8 : 7}">${vide('bi-cart', 'Aucune commande ne correspond à ces critères.', '#/commandes/nouvelle', 'Nouvelle commande')}</td></tr>`}</tbody>
            </table></div>
            ${pagination(donnees.pagination, (page) => lien('/commandes', { ...query, page }))}
        </div>`,
    });

    $('#filtres', zone).addEventListener('submit', (e) => {
        e.preventDefault();
        naviguer('/commandes', { statut: query.statut, q: e.target.q.value.trim(), fournisseur: e.target.fournisseur.value });
    });
}

export async function pageNouvelleCommande({ query }) {
    const ref = await session.chargerReferentiels(true);
    const produits = ref.produits.filter((p) => p.actif);
    const fournisseurs = ref.fournisseurs.filter((f) => f.actif);
    const produitInitial = produits.find((p) => String(p.id) === query.produit);

    const ligne = (produit = null) => html`<div class="tp-ligne-commande" data-ligne>
        <div class="row g-2 align-items-end">
            <div class="col-md-6 tp-champ"><label class="form-label">Produit <span class="text-danger">*</span></label>
                <select class="form-select" data-champ="produit" required><option value="">— Produit —</option>
                ${produits.map((p) => html`<option value="${p.id}" data-prix="${p.prixAchat}" ${produit?.id === p.id ? 'selected' : ''}>${p.reference} — ${p.nom}</option>`)}</select>
                <div class="invalid-feedback"></div></div>
            <div class="col-4 col-md-2 tp-champ"><label class="form-label">Quantité <span class="text-danger">*</span></label>
                <input type="number" class="form-control" data-champ="quantite" min="1" step="1" value="${produit ? Math.max(produit.seuilAlerte * 2 - produit.quantite, 1) : 1}" required>
                <div class="invalid-feedback"></div></div>
            <div class="col-5 col-md-2 tp-champ"><label class="form-label">Prix unitaire HT</label>
                <input type="number" class="form-control" data-champ="prixUnitaire" min="0" step="0.01" value="${produit ? produit.prixAchat.toFixed(2) : ''}" required>
                <div class="invalid-feedback"></div></div>
            <div class="col-3 col-md-2 d-flex align-items-center justify-content-end gap-2">
                <span class="small fw-semibold text-nowrap" data-sous-total>0,00 DH</span>
                <button type="button" class="btn btn-sm btn-light" data-supprimer-ligne title="Retirer la ligne"><i class="bi bi-trash text-danger"></i></button>
            </div>
        </div>
    </div>`;

    const zone = afficherPage({
        titre: 'Nouvelle commande',
        filAriane: [['Commandes', '/commandes']],
        sousTitre: 'La commande est transmise au fournisseur, qui la confirme puis l\'expédie depuis son espace.',
        contenu: html`<form id="formulaire"><div class="row g-3">
            <div class="col-lg-8">
                <div class="card mb-3"><div class="card-body p-4">
                    ${zoneErreurs()}
                    <div class="row">
                        ${champ({ nom: 'fournisseur', label: 'Fournisseur', type: 'select', requis: true, valeur: query.fournisseur, videOption: '— Choisir un fournisseur —', options: fournisseurs.map((f) => ({ valeur: f.id, libelle: f.nomEntreprise })) })}
                    </div>
                    <h6 class="fw-bold mb-3">Produits commandés</h6>
                    <div id="lignes">${ligne(produitInitial)}</div>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="ajouterLigne"><i class="bi bi-plus-lg me-1"></i>Ajouter un produit</button>
                    <div class="mt-3">${champ({ nom: 'commentaire', label: 'Commentaire pour le fournisseur', type: 'textarea', lignes: 2, attrs: html`maxlength="1000"` })}</div>
                </div></div>
            </div>
            <div class="col-lg-4">
                <div class="card position-sticky" style="top:90px"><div class="card-header">Récapitulatif</div><div class="card-body">
                    <div class="d-flex justify-content-between mb-2"><span class="text-secondary">Total HT</span><strong id="totalHt">0,00 DH</strong></div>
                    <div class="d-flex justify-content-between mb-2"><span class="text-secondary">TVA 20 %</span><span id="totalTva">0,00 DH</span></div>
                    <div class="d-flex justify-content-between border-top pt-2 fs-5"><span class="fw-semibold">Total TTC</span><strong class="text-primary" id="totalTtc">0,00 DH</strong></div>
                    <button type="submit" class="btn btn-primary w-100 mt-3"><i class="bi bi-send me-1"></i>Envoyer la commande</button>
                    <a href="#/commandes" class="btn btn-light w-100 mt-2">Annuler</a>
                </div></div>
            </div>
        </div></form>`,
    });

    const formulaire = $('#formulaire', zone);
    const conteneur = $('#lignes', formulaire);

    // Noms « lignes.N.champ » renumérotés pour correspondre aux erreurs renvoyées par l'API.
    const renumeroter = () => {
        $$('[data-ligne]', conteneur).forEach((el, i) => {
            $$('[data-champ]', el).forEach((c) => { c.name = `lignes.${i}.${c.dataset.champ}`; });
        });
    };
    const recalculer = () => {
        let total = 0;
        $$('[data-ligne]', conteneur).forEach((el) => {
            const st = (parseFloat($('[data-champ=quantite]', el).value) || 0) * (parseFloat($('[data-champ=prixUnitaire]', el).value) || 0);
            total += st;
            $('[data-sous-total]', el).textContent = dh(st);
        });
        $('#totalHt', zone).textContent = dh(total);
        $('#totalTva', zone).textContent = dh(total * 0.2);
        $('#totalTtc', zone).textContent = dh(total * 1.2);
        const nb = $$('[data-ligne]', conteneur).length;
        $$('[data-supprimer-ligne]', conteneur).forEach((b) => { b.disabled = nb <= 1; });
    };

    conteneur.addEventListener('change', (e) => {
        if (e.target.dataset.champ === 'produit') {
            const prix = e.target.selectedOptions[0]?.dataset.prix;
            if (prix) e.target.closest('[data-ligne]').querySelector('[data-champ=prixUnitaire]').value = parseFloat(prix).toFixed(2);
        }
        recalculer();
    });
    conteneur.addEventListener('input', recalculer);
    conteneur.addEventListener('click', (e) => {
        const bouton = e.target.closest('[data-supprimer-ligne]');
        if (!bouton) return;
        bouton.closest('[data-ligne]').remove();
        renumeroter();
        recalculer();
    });
    $('#ajouterLigne', zone).addEventListener('click', () => {
        conteneur.insertAdjacentHTML('beforeend', String(ligne()));
        renumeroter();
        recalculer();
        $('[data-ligne]:last-child select', conteneur).focus();
    });
    renumeroter();
    recalculer();

    brancherFormulaire(formulaire, async (donnees) => {
        const r = await api.post('/commandes', donnees);
        message(r.message, r.fournisseurNotifie === false ? 'warning' : 'success');
        naviguer(`/commandes/${r.commande.id}`);
    });
}

export async function pageCommande({ params }) {
    const [{ commande: c }, ref] = await Promise.all([api.get(`/commandes/${params.id}`), session.chargerReferentiels()]);
    const f = c.fournisseur;
    const estEnRetard = c.actions.enRetard;
    const peutRelancer = (c.actions.relancable ?? estEnRetard) && session.utilisateur?.role === 'administrateur';

    const zone = afficherPage({
        titre: `Commande ${c.reference}`,
        filAriane: [['Commandes', '/commandes']],
        sousTitre: html`${statutCommande(c)} · Passée le ${dateHeure(c.dateCommande)}${c.utilisateur ? ` par ${c.utilisateur.nom}` : ''}`,
        actions: html`
            ${c.actions.receptionnable ? html`<button class="btn btn-success" data-receptionner><i class="bi bi-box-arrow-in-down me-1"></i>Réceptionner la livraison</button>` : ''}
            ${c.actions.annulable ? html`<button class="btn btn-outline-danger" data-annuler><i class="bi bi-x-circle me-1"></i>Annuler la commande</button>` : ''}
            ${peutRelancer ? html`<button class="btn ${estEnRetard ? 'btn-warning' : 'btn-outline-primary'}" data-relancer><i class="bi bi-envelope me-1"></i>${estEnRetard ? 'Relancer le fournisseur' : 'Envoyer un e-mail au fournisseur'}</button>` : ''}
            <button type="button" class="btn btn-light" data-imprimer><i class="bi bi-printer me-1"></i>Imprimer</button>`,
        contenu: html`
        ${estEnRetard ? html`<div class="alert alert-warning"><i class="bi bi-clock-history me-2"></i>La date de livraison prévue est dépassée.</div>` : ''}
        <div class="card mb-3"><div class="card-body pb-1">${etapesCommande(c)}</div></div>
        ${peutRelancer ? html`<form id="formulaireRelance" class="card ${estEnRetard ? 'border-warning' : 'border-primary-subtle'} mb-3" novalidate>
            <div class="card-header ${estEnRetard ? 'text-warning-emphasis' : 'text-primary-emphasis'}"><i class="bi ${estEnRetard ? 'bi-exclamation-triangle' : 'bi-envelope'} me-2"></i>${estEnRetard ? 'Livraison en retard — e-mail au fournisseur' : 'E-mail au fournisseur'}</div>
            <div class="card-body">
                <p class="small text-secondary">${estEnRetard ? `La livraison était prévue le ${date(c.datePrevue)}. ` : ''}Votre message sera envoyé par e-mail à ${f.nomEntreprise}, avec une copie à l’administrateur.</p>
                ${zoneErreurs()}
                ${champ({
                    nom: 'message',
                    label: 'Message au fournisseur',
                    type: 'textarea',
                    valeur: estEnRetard
                        ? `La livraison de la commande ${c.reference} était prévue le ${date(c.datePrevue)}. Pourriez-vous nous communiquer son état actuel et une nouvelle date de livraison estimée ? Merci.`
                        : `Pourriez-vous nous communiquer l’état actuel de la commande ${c.reference} et une date de livraison estimée ? Merci.`,
                    requis: true,
                    lignes: 4,
                    aide: 'Entre 10 et 2000 caractères.',
                    attrs: html`minlength="10" maxlength="2000"`,
                })}
                <button type="submit" class="btn ${estEnRetard ? 'btn-warning' : 'btn-primary'}"><i class="bi bi-envelope me-1"></i>Envoyer l’e-mail</button>
            </div>
        </form>` : ''}
        <div class="row g-3">
            <div class="col-lg-8">
                ${detailCommande(c)}
                ${c.facture ? html`<div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-receipt me-2 text-primary"></i>Facture ${c.facture.numeroFacture} du ${date(c.facture.dateFacture)}</span>
                        ${badge(c.facture.statutLibelle, c.facture.statutCouleur)}
                    </div>
                    <div class="card-body">
                        <div class="row text-center g-3 mb-3">
                            <div class="col-4"><div class="small text-secondary">Montant TTC</div><div class="fw-bold">${dh(c.facture.montantTtc)}</div></div>
                            <div class="col-4"><div class="small text-secondary">Déjà payé</div><div class="fw-bold text-success">${dh(c.montantPaye)}</div></div>
                            <div class="col-4"><div class="small text-secondary">Reste à payer</div><div class="fw-bold ${c.resteAPayer > 0 ? 'text-danger' : ''}">${dh(c.resteAPayer)}</div></div>
                        </div>
                        ${tableauPaiements(c.paiements)}
                        ${c.resteAPayer > 0 ? html`<h6 class="fw-bold mt-2"><i class="bi bi-cash-coin me-1 text-success"></i>Enregistrer un paiement</h6>
                        <form id="formulairePaiement">
                            ${zoneErreurs()}
                            <div class="row g-2">
                                ${champ({ nom: 'montant', label: 'Montant (DH)', type: 'number', requis: true, valeur: c.resteAPayer.toFixed(2), col: 'col-md-3', attrs: html`min="0.01" step="0.01" max="${c.resteAPayer.toFixed(2)}"` })}
                                ${champ({ nom: 'datePaiement', label: 'Date du paiement', type: 'date', requis: true, valeur: aujourdhui(), col: 'col-md-3', attrs: html`max="${aujourdhui()}"` })}
                                ${champ({ nom: 'modePaiement', label: 'Mode de paiement', type: 'select', requis: true, col: 'col-md-3', options: Object.entries(ref.modesPaiement).map(([v, l]) => ({ valeur: v, libelle: l })) })}
                                ${champ({ nom: 'referenceOperation', label: 'Référence de l\'opération', col: 'col-md-3', placeholder: 'N° de virement ou de chèque', attrs: html`maxlength="100"` })}
                            </div>
                            <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check-lg me-1"></i>Enregistrer le paiement</button>
                        </form>` : ''}
                    </div>
                </div>` : ''}
            </div>
            <div class="col-lg-4">
                <div class="card mb-3"><div class="card-header">Fournisseur</div><div class="card-body">
                    <a href="#/fournisseurs/${f.id}" class="fw-bold d-block mb-1">${f.nomEntreprise}</a>
                    <div class="small text-secondary">${f.nomContact}<br>${f.telephone}<br>${f.email}</div>
                </div></div>
                ${carteLivraison(c)}
                ${c.commentaire ? html`<div class="card"><div class="card-header">Commentaire</div><div class="card-body small" style="white-space:pre-line">${c.commentaire}</div></div>` : ''}
            </div>
        </div>`,
    });

    $('[data-imprimer]', zone).addEventListener('click', () => window.print());

    $('[data-receptionner]', zone)?.addEventListener('click', async () => {
        const ok = await confirmer({
            titre: 'Réceptionner la commande',
            texte: `Confirmer la réception ? Une entrée de stock sera enregistrée pour chaque produit (${c.nombreArticles} article(s)) et la facture sera générée.`,
            bouton: 'Réceptionner',
            classe: 'btn-success',
        });
        if (!ok) return;
        try {
            const r = await api.post(`/commandes/${c.id}/receptionner`);
            session.invaliderReferentiels();
            message(r.message);
            naviguer(`/commandes/${c.id}`);
        } catch (erreur) {
            messageErreur(erreur);
        }
    });

    $('[data-annuler]', zone)?.addEventListener('click', async () => {
        const ok = await confirmer({
            titre: 'Annuler la commande',
            texte: `Annuler la commande ${c.reference} ? Le fournisseur sera notifié.`,
            bouton: 'Annuler la commande',
            motif: true,
        });
        if (!ok) return;
        try {
            const r = await api.post(`/commandes/${c.id}/annuler`, { motif: ok.motif });
            message(r.message);
            naviguer(`/commandes/${c.id}`);
        } catch (erreur) {
            messageErreur(erreur);
        }
    });

    // Le bouton du haut amène au formulaire d'e-mail.
    $('[data-relancer]', zone)?.addEventListener('click', () => {
        const formulaire = $('#formulaireRelance', zone);
        formulaire?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        $('textarea', formulaire)?.focus();
    });

    const formulaireRelance = $('#formulaireRelance', zone);
    if (formulaireRelance) {
        brancherFormulaire(formulaireRelance, async (donnees) => {
            const r = await api.post(`/commandes/${c.id}/relancer`, donnees);
            message(r.message);
            naviguer(`/commandes/${c.id}`);
        });
    }

    const formulairePaiement = $('#formulairePaiement', zone);
    if (formulairePaiement) {
        brancherFormulaire(formulairePaiement, async (donnees) => {
            const r = await api.post(`/commandes/${c.id}/paiements`, donnees);
            message(r.message, r.emailEnvoye === false ? 'warning' : 'success');
            naviguer(`/commandes/${c.id}`);
        });
    }
}

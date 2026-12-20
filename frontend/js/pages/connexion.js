/*
 * Authentification (4.1) : une page de connexion par espace.
 *  - #/connexion               : choix de l'espace (gestionnaire ou fournisseur)
 *  - #/connexion/gestionnaire  : gestionnaires de stock
 *  - #/connexion/fournisseur   : fournisseurs
 *  - #/admin                   : administrateurs (accès séparé, non proposé dans le menu « Connexion »)
 * L'API vérifie que le compte correspond à l'espace choisi (champ « espace »).
 */
import { api } from '../api.js';
import { NOM_APPLICATION } from '../config.js';
import { $, html } from '../outils.js';
import { naviguer } from '../routeur.js';
import { session } from '../session.js';
import { brancherFormulaire, brancherVoirMotDePasse, zoneErreurs } from '../ui.js';

export const ESPACES_CONNEXION = {
    gestionnaire: {
        chemin: '/connexion/gestionnaire',
        titre: 'Espace gestionnaire',
        description: 'Stock, commandes fournisseurs et rapports',
        icone: 'bi-boxes',
        placeholder: 'nom@technoplus.ma',
        accroche: 'Pilotez votre stock en temps réel.',
        texte: 'Produits, entrées et sorties, alertes de stock faible, commandes fournisseurs et rapports Excel : toute la gestion de stock de TechnoPlus réunie dans une seule application.',
        atouts: [
            ['bi-arrow-left-right', 'Mouvements fiables', 'Stock recalculé automatiquement à chaque entrée ou sortie validée.'],
            ['bi-bell', 'Alertes automatiques', 'Les produits sous le seuil minimum sont signalés immédiatement.'],
            ['bi-file-earmark-excel', 'Rapports Excel', 'État du stock, historique et alertes exportés en un clic.'],
        ],
    },
    fournisseur: {
        chemin: '/connexion/fournisseur',
        titre: 'Espace fournisseur',
        description: 'Commandes reçues, factures et paiements',
        icone: 'bi-truck',
        placeholder: 'contact@votre-entreprise.ma',
        accroche: 'Collaborez avec TechnoPlus en toute transparence.',
        texte: 'Retrouvez les commandes que TechnoPlus vous adresse, confirmez vos expéditions et suivez vos factures et vos paiements.',
        atouts: [
            ['bi-inbox', 'Commandes reçues', 'Chaque nouvelle commande vous est notifiée dès son envoi.'],
            ['bi-send-check', 'Expéditions', 'Confirmez la préparation et annoncez la date de livraison.'],
            ['bi-receipt', 'Factures et paiements', 'Suivez ce qui a été facturé, payé et ce qui reste dû.'],
        ],
    },
    administrateur: {
        chemin: '/admin',
        titre: 'Espace administrateur',
        description: 'Comptes, rôles et supervision',
        icone: 'bi-shield-lock',
        placeholder: 'admin@technoplus.ma',
        accroche: 'Administration de la plateforme.',
        texte: 'Accès réservé aux administrateurs de TechnoPlus : gestion des comptes, attribution des rôles et supervision de l’ensemble des modules.',
        atouts: [
            ['bi-people', 'Comptes et rôles', 'Création des accès, activation et désactivation des utilisateurs.'],
            ['bi-grid-1x2', 'Vue d’ensemble', 'Accès à tous les modules de gestion du stock.'],
            ['bi-shield-check', 'Accès protégé', 'Seuls les comptes administrateurs sont acceptés sur cette page.'],
        ],
    },
};

/** Page de connexion adaptée à un rôle (session expirée). */
export function cheminConnexionPourRole(role) {
    return ESPACES_CONNEXION[role]?.chemin || '/connexion';
}

/** Page de connexion la plus probable pour une adresse protégée demandée sans être connecté. */
export function cheminConnexionPourPage(chemin) {
    if (chemin.startsWith('/espace-fournisseur')) return ESPACES_CONNEXION.fournisseur.chemin;
    if (chemin.startsWith('/utilisateurs')) return ESPACES_CONNEXION.administrateur.chemin;
    return '/connexion';
}

/** Espace d'une adresse de connexion : null pour le choix (#/connexion), undefined si ce n'en est pas une. */
export function espacePourChemin(chemin) {
    if (chemin === '/connexion') return null;
    return Object.keys(ESPACES_CONNEXION).find((cle) => ESPACES_CONNEXION[cle].chemin === chemin);
}

let destinationApresConnexion = null;

/** Mémorise la page demandée avant la connexion pour y revenir ensuite. */
export function memoriserDestination(chemin, query) {
    if (chemin && !['/', '/accueil'].includes(chemin) && espacePourChemin(chemin) === undefined) {
        destinationApresConnexion = { chemin, query };
    }
}

function panneauVisuel(contenu, admin) {
    return html`<section class="tp-connexion-visuel">
        <a href="#/accueil" class="d-flex align-items-center gap-3 text-white" title="Retour à l'accueil">
            <div class="tp-marque-logo"><i class="bi ${admin ? 'bi-shield-lock' : 'bi-box-seam'}"></i></div>
            <div>
                <div class="fw-bold fs-5">${NOM_APPLICATION}</div>
                <div class="small opacity-75">${admin ? 'Administration' : 'Matériel informatique · Casablanca'}</div>
            </div>
        </a>
        <div style="max-width:470px">
            <h2 class="mb-3">${contenu.accroche}</h2>
            <p class="opacity-75 mb-4">${contenu.texte}</p>
            ${contenu.atouts.map(([icone, titre, texte]) => html`<div class="tp-atout"><i class="bi ${icone}"></i><div><strong>${titre}</strong><div class="small opacity-75">${texte}</div></div></div>`)}
        </div>
        <div class="small opacity-50">© ${new Date().getFullYear()} ${NOM_APPLICATION} — Version académique 2.0</div>
    </section>`;
}

/** #/connexion : choix entre l'espace gestionnaire et l'espace fournisseur. */
function pageChoixEspace() {
    document.title = `Connexion · ${NOM_APPLICATION}`;
    const choix = ['gestionnaire', 'fournisseur'].map((cle) => ESPACES_CONNEXION[cle]);
    $('#app').innerHTML = String(html`<div class="tp-connexion">
        ${panneauVisuel({
            accroche: 'Un espace pour chaque métier.',
            texte: 'Gestionnaires de stock et fournisseurs disposent chacun d’un espace adapté à leur travail, avec uniquement les fonctions dont ils ont besoin.',
            atouts: [
                ['bi-boxes', 'Gestionnaires', 'Stock, mouvements, commandes fournisseurs et rapports.'],
                ['bi-truck', 'Fournisseurs', 'Commandes reçues, expéditions, factures et paiements.'],
                ['bi-shield-check', 'Accès contrôlé', 'Chaque compte n’est accepté que dans son propre espace.'],
            ],
        }, false)}
        <section class="tp-connexion-formulaire">
            <div class="tp-connexion-boite">
                <a href="#/accueil" class="tp-retour-accueil"><i class="bi bi-arrow-left"></i> Retour à l'accueil</a>
                <h1 class="h3 fw-bold mb-1">Connexion</h1>
                <p class="text-secondary mb-4">Choisissez votre espace pour vous connecter.</p>
                <div class="d-grid gap-3">
                    ${choix.map((e) => html`<a href="#${e.chemin}" class="tp-choix-espace">
                        <span class="tp-choix-icone"><i class="bi ${e.icone}"></i></span>
                        <span class="flex-grow-1"><strong>${e.titre}</strong><small>${e.description}</small></span>
                        <i class="bi bi-chevron-right"></i>
                    </a>`)}
                </div>
            </div>
        </section>
    </div>`);
}

/** Formulaire de connexion d'un espace (sans espace : page de choix). */
export function pageConnexion(cleEspace = null) {
    const espace = ESPACES_CONNEXION[cleEspace];
    if (!espace) {
        pageChoixEspace();
        return;
    }
    const admin = cleEspace === 'administrateur';
    const autre = cleEspace === 'gestionnaire' ? ESPACES_CONNEXION.fournisseur : ESPACES_CONNEXION.gestionnaire;
    document.title = `${espace.titre} · ${NOM_APPLICATION}`;

    $('#app').innerHTML = String(html`<div class="tp-connexion ${admin ? 'tp-connexion-admin' : ''}">
        ${panneauVisuel(espace, admin)}
        <section class="tp-connexion-formulaire">
            <div class="tp-connexion-boite">
                <a href="${admin ? '#/accueil' : '#/connexion'}" class="tp-retour-accueil"><i class="bi bi-arrow-left"></i> ${admin ? 'Retour à l\'accueil' : 'Changer d\'espace'}</a>
                <span class="tp-espace-badge"><i class="bi ${espace.icone}"></i>${espace.titre}</span>
                <h1 class="h3 fw-bold mb-1">Connexion</h1>
                <p class="text-secondary mb-4">${admin ? 'Accès réservé aux administrateurs.' : 'Saisissez vos identifiants pour accéder à votre espace.'}</p>
                <form id="formulaireConnexion">
                    ${zoneErreurs()}
                    <div class="mb-3">
                        <label for="email" class="form-label">Adresse e-mail</label>
                        <div class="input-group has-validation">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" id="email" name="email" class="form-control" autocomplete="email" placeholder="${espace.placeholder}" required autofocus>
                            <div class="invalid-feedback">Saisissez une adresse e-mail valide.</div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="mot_de_passe" class="form-label">Mot de passe</label>
                        <div class="input-group has-validation">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control avec-bouton" autocomplete="current-password" placeholder="••••••••" required>
                            <button type="button" class="btn btn-voir" data-voir-mdp aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button>
                            <div class="invalid-feedback">Le mot de passe est obligatoire.</div>
                        </div>
                    </div>
                    <button class="btn ${admin ? 'btn-dark' : 'btn-primary'} w-100 py-2 mt-2" type="submit">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Se connecter
                    </button>
                </form>
                ${admin ? '' : html`<p class="small text-center mt-4 mb-0">Vous êtes ${cleEspace === 'gestionnaire' ? 'fournisseur' : 'gestionnaire de stock'} ? <a href="#${autre.chemin}" class="fw-semibold">${autre.titre}</a></p>`}
                <p class="small text-secondary mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Mot de passe oublié ? Contactez l'administrateur de l'application. Après 5 tentatives échouées, l'accès est bloqué pendant 15 minutes.</p>
            </div>
        </section>
    </div>`);

    const formulaire = $('#formulaireConnexion');
    brancherVoirMotDePasse(formulaire);
    brancherFormulaire(formulaire, async (donnees) => {
        await api.post('/connexion', { email: donnees.email, mot_de_passe: donnees.mot_de_passe, espace: cleEspace });
        await session.charger();
        const destination = destinationApresConnexion;
        destinationApresConnexion = null;
        if (destination) {
            naviguer(destination.chemin, destination.query);
        } else {
            naviguer(session.accueil);
        }
    });
}

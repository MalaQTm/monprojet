/*
 * Mise en page de l'application : menu latéral (selon le rôle), barre supérieure, notifications.
 */
import { api } from './api.js';
import { NOM_APPLICATION, SLOGAN } from './config.js';
import { $, $$, html, dateHeure, tronquer } from './outils.js';
import { lien, naviguer } from './routeur.js';
import { session } from './session.js';
import { message, messageErreur } from './ui.js';

const MENU_GESTION = [
    { titre: 'Pilotage' },
    { chemin: '/tableau-de-bord', icone: 'bi-grid-1x2', libelle: 'Tableau de bord' },
    { chemin: '/alertes', icone: 'bi-bell', libelle: 'Alertes de stock', badge: () => session.compteurs.alertes },
    { titre: 'Stock' },
    { chemin: '/produits', icone: 'bi-laptop', libelle: 'Produits' },
    { chemin: '/categories', icone: 'bi-tags', libelle: 'Catégories' },
    { chemin: '/mouvements/entree', icone: 'bi-box-arrow-in-down', libelle: 'Entrée de stock' },
    { chemin: '/mouvements/sortie', icone: 'bi-box-arrow-up', libelle: 'Sortie de stock' },
    { chemin: '/mouvements', icone: 'bi-clock-history', libelle: 'Historique', exact: true },
    { titre: 'Achats' },
    { chemin: '/fournisseurs', icone: 'bi-truck', libelle: 'Fournisseurs' },
    { chemin: '/commandes', icone: 'bi-cart3', libelle: 'Commandes' },
    { titre: 'Analyse' },
    { chemin: '/rapports', icone: 'bi-file-earmark-excel', libelle: 'Export Excel' },
];

const MENU_ADMIN = [
    { titre: 'Administration' },
    { chemin: '/utilisateurs', icone: 'bi-people', libelle: 'Utilisateurs' },
];

const MENU_FOURNISSEUR = [
    { titre: 'Mon espace' },
    { chemin: '/espace-fournisseur', icone: 'bi-grid-1x2', libelle: 'Tableau de bord', exact: true },
    { chemin: '/espace-fournisseur/commandes', icone: 'bi-cart3', libelle: 'Mes commandes' },
    { chemin: '/espace-fournisseur/factures', icone: 'bi-receipt', libelle: 'Factures' },
    { chemin: '/espace-fournisseur/paiements', icone: 'bi-cash-coin', libelle: 'Paiements' },
    { chemin: '/espace-fournisseur/profil', icone: 'bi-building', libelle: 'Mon profil' },
];

function elementsMenu() {
    if (session.aLeRole('ROLE_FOURNISSEUR')) return MENU_FOURNISSEUR;
    return session.aLeRole('ROLE_ADMIN') ? [...MENU_GESTION, ...MENU_ADMIN] : MENU_GESTION;
}

function estActif(element, chemin) {
    if (element.exact) return chemin === element.chemin;
    return chemin === element.chemin || chemin.startsWith(`${element.chemin}/`);
}

function menu(chemin) {
    // L'entrée la plus précise l'emporte (« /mouvements/entree » plutôt que « /mouvements »).
    const actifs = elementsMenu().filter((e) => e.chemin && estActif(e, chemin));
    const actif = actifs.sort((a, b) => b.chemin.length - a.chemin.length)[0];

    return html`${elementsMenu().map((e) => {
        if (e.titre) return html`<div class="tp-menu-titre">${e.titre}</div>`;
        const badge = e.badge ? e.badge() : 0;
        return html`<a href="#${e.chemin}" class="${e === actif ? 'active' : ''}" ${e === actif ? html`aria-current="page"` : ''}>
            <i class="bi ${e.icone}"></i><span>${e.libelle}</span>
            ${badge ? html`<span class="badge rounded-pill bg-danger">${badge}</span>` : ''}
        </a>`;
    })}`;
}

function barreLaterale(chemin) {
    const u = session.utilisateur;
    return html`<aside class="tp-sidebar" aria-label="Menu principal">
        <a href="#${session.accueil}" class="tp-marque">
            <div class="tp-marque-logo"><i class="bi bi-box-seam"></i></div>
            <div>
                <div class="tp-marque-nom">${NOM_APPLICATION}</div>
                <div class="tp-marque-slogan">${session.aLeRole('ROLE_FOURNISSEUR') ? 'Espace fournisseur' : SLOGAN}</div>
            </div>
        </a>
        <nav class="tp-menu" id="menuPrincipal">${menu(chemin)}</nav>
        <div class="tp-sidebar-pied">
            <i class="bi bi-shield-lock me-1"></i> Connecté en tant que<br>
            <strong class="text-white">${u.roleLibelle}</strong>
            ${u.fournisseur ? html`<br><span>${u.fournisseur.nomEntreprise}</span>` : ''}
        </div>
    </aside>`;
}

function menuNotifications() {
    const nonLues = session.compteurs.notificationsNonLues;
    return html`<button class="btn-icone" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifications">
            <i class="bi bi-bell"></i>
            ${nonLues > 0 ? html`<span class="tp-pastille">${nonLues > 99 ? '99+' : nonLues}</span>` : ''}
        </button>
        <div class="dropdown-menu dropdown-menu-end tp-notif-menu">
            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom bg-light">
                <strong>Notifications</strong>
                ${nonLues > 0 ? html`<button type="button" class="btn btn-link btn-sm p-0" data-tout-lire>Tout marquer comme lu</button>` : ''}
            </div>
            ${session.notifications.length ? session.notifications.map((n) => html`
                <a href="#" class="dropdown-item d-flex gap-2 ${n.lue ? '' : 'non-lue'}" data-notification="${n.id}">
                    <i class="bi ${n.icone} mt-1"></i>
                    <div class="small">
                        <div class="fw-semibold titre">${n.titre}</div>
                        <div class="text-secondary">${tronquer(n.message, 90)}</div>
                        <div class="text-secondary opacity-75" style="font-size:.72rem">${dateHeure(n.dateCreation)}</div>
                    </div>
                </a>`) : html`<div class="text-center text-secondary small py-4"><i class="bi bi-bell-slash d-block fs-4 mb-1"></i>Aucune notification</div>`}
            <a href="#/notifications" class="d-block text-center small py-2 fw-semibold">Voir toutes les notifications</a>
        </div>`;
}

function barreSuperieure() {
    const u = session.utilisateur;
    const gestion = session.aLeRole('ROLE_GESTIONNAIRE');
    return html`<header class="tp-topbar">
        <button type="button" class="btn-icone d-lg-none" data-basculer-menu aria-label="Ouvrir le menu"><i class="bi bi-list fs-5"></i></button>
        ${gestion ? html`<form class="d-none d-md-block flex-grow-1" style="max-width:420px" role="search" id="rechercheGlobale">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0" style="border-radius:10px 0 0 10px;border-color:#cbd5e1"><i class="bi bi-search text-secondary"></i></span>
                <input type="search" name="q" class="form-control border-start-0 ps-0" placeholder="Rechercher un produit (nom, référence)…" aria-label="Rechercher un produit">
            </div>
        </form>` : ''}
        <div class="ms-auto d-flex align-items-center gap-2">
            ${gestion ? html`<div class="dropdown d-none d-sm-block">
                <button class="btn btn-primary btn-sm px-3 dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" style="height:40px">
                    <i class="bi bi-lightning-charge me-1"></i> Actions rapides
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius:12px">
                    <li><a class="dropdown-item py-2" href="#/mouvements/entree"><i class="bi bi-box-arrow-in-down text-success me-2"></i>Nouvelle entrée</a></li>
                    <li><a class="dropdown-item py-2" href="#/mouvements/sortie"><i class="bi bi-box-arrow-up text-primary me-2"></i>Nouvelle sortie</a></li>
                    <li><a class="dropdown-item py-2" href="#/produits/nouveau"><i class="bi bi-plus-square me-2"></i>Ajouter un produit</a></li>
                    <li><a class="dropdown-item py-2" href="#/commandes/nouvelle"><i class="bi bi-cart-plus me-2"></i>Passer une commande</a></li>
                </ul>
            </div>` : ''}
            <div class="dropdown" id="zoneNotifications">${menuNotifications()}</div>
            <div class="dropdown">
                <button class="btn d-flex align-items-center gap-2 border-0 p-1 pe-2" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="tp-avatar">${u.initiales}</span>
                    <span class="text-start d-none d-md-block lh-sm">
                        <span class="d-block fw-semibold small">${u.nom}</span>
                        <span class="d-block text-secondary" style="font-size:.72rem">${u.roleLibelle}</span>
                    </span>
                    <i class="bi bi-chevron-down small text-secondary d-none d-md-inline"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius:12px;min-width:220px">
                    <li class="px-3 py-2 small text-secondary">${u.email}</li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item py-2" href="#${session.aLeRole('ROLE_FOURNISSEUR') ? '/espace-fournisseur/profil' : '/profil'}"><i class="bi bi-person-circle me-2"></i>Mon profil</a></li>
                    <li><a class="dropdown-item py-2" href="#/notifications"><i class="bi bi-bell me-2"></i>Notifications</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><button type="button" class="dropdown-item py-2 text-danger" data-deconnexion><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</button></li>
                </ul>
            </div>
        </div>
    </header>`;
}

/** Affiche la structure de l'application (si elle n'est pas déjà affichée) et met le menu à jour. */
export function afficherStructure(chemin) {
    const app = $('#app');
    if (!$('.tp-app', app)) {
        app.innerHTML = String(html`<div class="tp-app">
            <div id="zoneBarreLaterale"></div>
            <div class="tp-voile"></div>
            <div class="tp-principal">
                <div id="zoneBarreSuperieure"></div>
                <main class="tp-contenu" id="contenu" tabindex="-1"></main>
                <footer class="tp-pied d-flex flex-wrap justify-content-between gap-2">
                    <span>© ${new Date().getFullYear()} ${NOM_APPLICATION} — Application de gestion de stock</span>
                    <span>Version 2.0 · Frontend / API séparés · Groupe 5</span>
                </footer>
            </div>
        </div>`);
        brancherStructure(app);
    }
    $('#zoneBarreLaterale').innerHTML = String(barreLaterale(chemin));
    $('#zoneBarreSuperieure').innerHTML = String(barreSuperieure());
    fermerMenuMobile();
}

/** Met à jour les compteurs (cloche, alertes) sans recharger la page. */
export async function rafraichirCompteurs(chemin) {
    try {
        if (await session.charger()) {
            $('#menuPrincipal') && ($('#menuPrincipal').innerHTML = String(menu(chemin)));
            $('#zoneNotifications') && ($('#zoneNotifications').innerHTML = String(menuNotifications()));
        }
    } catch {
        // Compteurs non critiques : erreur ignorée.
    }
}

/* ---------- Notifications en direct ---------- */
const INTERVALLE_NOTIFICATIONS = 15000;
let minuterieNotifications = null;
let notificationsConnues = null;

/** Affiche une fenêtre en bas à droite pour une notification qui vient d'arriver. */
function afficherNouvelleNotification(n) {
    const el = document.createElement('div');
    el.className = 'alert alert-primary shadow d-flex gap-2 align-items-start tp-message';
    el.setAttribute('role', 'status');
    el.innerHTML = String(html`<i class="bi ${n.icone} mt-1"></i>
        <div class="flex-grow-1">
            <div class="fw-semibold">${n.titre}</div>
            <div class="small">${tronquer(n.message, 140)}</div>
            ${n.lien ? html`<button type="button" class="btn btn-sm btn-primary mt-2" data-ouvrir>Voir</button>` : ''}
        </div>
        <button type="button" class="btn-close" aria-label="Fermer"></button>`);
    $('.btn-close', el).addEventListener('click', () => el.remove());
    $('[data-ouvrir]', el)?.addEventListener('click', async () => {
        el.remove();
        await api.post(`/notifications/${n.id}/lue`).catch(() => null);
        naviguer(n.lien);
    });
    $('#zoneMessages').appendChild(el);
    setTimeout(() => el.remove(), 15000);
}

/** Interroge l'API toutes les 15 s : met à jour la cloche et signale les nouvelles notifications. */
export function surveillerNotifications() {
    notificationsConnues ??= new Set();
    session.notifications.forEach((n) => notificationsConnues.add(n.id));
    if (minuterieNotifications) return;
    minuterieNotifications = setInterval(async () => {
        if (!session.estConnecte() || document.hidden || !$('#zoneNotifications')) return;
        try {
            if (!(await session.charger())) return;
        } catch {
            return;
        }
        const nouvelles = session.notifications.filter((n) => !n.lue && !notificationsConnues.has(n.id));
        session.notifications.forEach((n) => notificationsConnues.add(n.id));
        if (!$('#zoneNotifications .dropdown-menu.show')) {
            $('#zoneNotifications').innerHTML = String(menuNotifications());
        }
        nouvelles.reverse().forEach(afficherNouvelleNotification);
    }, INTERVALLE_NOTIFICATIONS);
}

function fermerMenuMobile() {
    $('.tp-sidebar')?.classList.remove('ouverte');
    $('.tp-voile')?.classList.remove('visible');
}

function brancherStructure(app) {
    app.addEventListener('click', async (e) => {
        if (e.target.closest('[data-basculer-menu]')) {
            const ouverte = !$('.tp-sidebar').classList.contains('ouverte');
            $('.tp-sidebar').classList.toggle('ouverte', ouverte);
            $('.tp-voile').classList.toggle('visible', ouverte);
            return;
        }
        if (e.target.closest('.tp-voile')) {
            fermerMenuMobile();
            return;
        }
        const notification = e.target.closest('[data-notification]');
        if (notification) {
            e.preventDefault();
            try {
                const { lien: cible } = await api.post(`/notifications/${notification.dataset.notification}/lue`);
                bootstrap.Dropdown.getInstance($('#zoneNotifications [data-bs-toggle]'))?.hide();
                naviguer(cible || '/notifications');
            } catch (erreur) {
                messageErreur(erreur);
            }
            return;
        }
        if (e.target.closest('[data-tout-lire]')) {
            try {
                const reponse = await api.post('/notifications/tout-lire');
                message(reponse.message);
                await rafraichirCompteurs(window.location.hash.slice(1).split('?')[0]);
            } catch (erreur) {
                messageErreur(erreur);
            }
            return;
        }
        if (e.target.closest('[data-deconnexion]')) {
            try {
                await api.post('/deconnexion');
            } catch {
                // Session déjà terminée : rien à faire.
            }
            session.vider();
            message('Vous êtes déconnecté.', 'info');
            naviguer('/accueil');
        }
    });

    app.addEventListener('submit', (e) => {
        if (e.target.id === 'rechercheGlobale') {
            e.preventDefault();
            naviguer('/produits', { q: e.target.q.value.trim() });
        }
    });
}

/**
 * Affiche une page : en-tête (fil d'Ariane, titre, actions) puis contenu.
 * @returns {HTMLElement} la zone de contenu, pour brancher les événements.
 */
export function afficherPage({ titre, sousTitre = null, filAriane = [], actions = '', contenu = '' }) {
    document.title = `${titre} · ${NOM_APPLICATION}`;
    const zone = $('#contenu');
    zone.innerHTML = String(html`<div class="tp-entete">
            <div>
                ${filAriane.length ? html`<nav aria-label="Fil d'Ariane"><ol class="breadcrumb small mb-1">
                    ${filAriane.map(([libelle, chemin]) => html`<li class="breadcrumb-item"><a href="${lien(chemin)}">${libelle}</a></li>`)}
                    <li class="breadcrumb-item active" aria-current="page">${titre}</li>
                </ol></nav>` : ''}
                <h1>${titre}</h1>
                ${sousTitre ? html`<p class="tp-sous-titre">${sousTitre}</p>` : ''}
            </div>
            <div class="d-flex flex-wrap gap-2">${actions}</div>
        </div>
        ${contenu}`);
    window.scrollTo({ top: 0 });
    return zone;
}

/** Affiche une erreur à la place du contenu de la page. */
export function afficherErreurPage(erreur) {
    const introuvable = erreur?.statut === 404;
    const refuse = erreur?.statut === 403;
    afficherPage({
        titre: introuvable ? 'Page introuvable' : refuse ? 'Accès refusé' : 'Erreur',
        contenu: html`<div class="card"><div class="card-body">
            <div class="tp-vide">
                <i class="bi ${introuvable ? 'bi-signpost-split' : refuse ? 'bi-shield-lock' : 'bi-exclamation-octagon'}"></i>
                <p class="mb-3">${erreur?.message || 'Une erreur est survenue.'}</p>
                <a href="#${session.accueil}" class="btn btn-primary btn-sm"><i class="bi bi-house me-1"></i>Retour à l'accueil</a>
            </div>
        </div></div>`,
    });
}

export { $$ };

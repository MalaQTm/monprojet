/*
 * Page d'accueil publique de TechnoPlus : en-tête, hero avec carrousel 3D rotatif,
 * présentation, services, espaces, aide (FAQ + assistant) et pied de page.
 * Textes disponibles en français et en anglais (choix mémorisé dans le navigateur).
 */
import { NOM_APPLICATION } from '../config.js';
import { $, $$, html } from '../outils.js';
import { session } from '../session.js';

/* ------------------------------------------------------------------ Textes */

const TEXTES = {
    fr: {
        titrePage: 'Accueil',
        nav: { accueil: 'Accueil', apropos: 'À propos', services: 'Services', communaute: 'Communauté', aide: 'Aide' },
        menu: 'Ouvrir le menu',
        langue: 'Langue',
        seConnecter: 'Se connecter',
        connexion: 'Connexion',
        choisirEspace: 'Choisissez votre espace',
        espaces: {
            gestionnaire: ['Espace gestionnaire', 'Stock, commandes et rapports'],
            fournisseur: ['Espace fournisseur', 'Commandes, factures et paiements'],
            administrateur: ['Espace administrateur', 'Comptes, rôles et supervision'],
        },
        accesAdmin: 'Accès administrateur',
        monEspace: 'Mon espace',
        badge: 'Gestion de stock intelligente',
        titreA: 'Votre matériel informatique,',
        titreB: 'parfaitement maîtrisé',
        sousTitre: 'Centralisez vos produits, suivez chaque mouvement et anticipez les ruptures grâce à une plateforme claire et efficace.',
        decouvrir: 'Découvrir nos services',
        atouts: ['Accès sécurisé par rôle', 'Stock à jour en temps réel', 'Rapports Excel en un clic'],
        categories: ['Postes complets', 'Ordinateurs portables', 'Écrans', 'Périphériques', 'Réseau', 'Imprimantes'],
        carrousel: { precedent: 'Catégorie précédente', suivant: 'Catégorie suivante', glisser: 'Faites glisser pour tourner', afficher: 'Afficher', libelle: 'Catégories de matériel' },
        defiler: 'Défiler',
        apropos: {
            surtitre: 'À propos',
            titre: 'Le partenaire informatique des entreprises de Casablanca',
            texte1: 'TechnoPlus commercialise du matériel informatique : ordinateurs, écrans, périphériques, équipements réseau et imprimantes. Pour servir ses clients sans rupture, l’entreprise s’appuie sur une plateforme de gestion de stock conçue sur mesure.',
            texte2: 'Chaque entrée, chaque sortie et chaque commande fournisseur y est tracée avec l’utilisateur qui l’a enregistrée. Les équipes savent à tout moment ce qui est disponible, ce qui manque et ce qui arrive.',
            points: ['Un référentiel unique pour tous les produits', 'Des alertes dès qu’un seuil est atteint', 'Un espace dédié pour chaque fournisseur'],
            stats: [[3, '', 'espaces dédiés selon le rôle'], [5, '', 'rapports Excel prêts à l’emploi'], [15, '', 'règles de gestion contrôlées'], [100, ' %', 'en ligne, sans installation']],
        },
        services: {
            surtitre: 'Services',
            titre: 'Tout ce qu’il faut pour piloter votre stock',
            intro: 'Des outils pensés pour le quotidien des gestionnaires : simples à prendre en main, fiables dans la durée.',
            elements: [
                ['Catalogue produits', 'Références uniques, catégories, prix d’achat et de vente, seuils d’alerte : un catalogue complet, avec recherche et filtres.'],
                ['Entrées et sorties', 'Le stock est recalculé à chaque mouvement validé. Une sortie supérieure au stock disponible est automatiquement refusée.'],
                ['Alertes de stock', 'Les produits sous leur seuil minimum sont signalés immédiatement, avec un accès direct au réapprovisionnement.'],
                ['Commandes fournisseurs', 'Création des commandes, suivi des étapes jusqu’à la livraison, réception automatique en stock et facturation.'],
                ['Tableau de bord', 'Indicateurs clés, valeur du stock, graphiques des mouvements et répartition par catégorie, en un coup d’œil.'],
                ['Export Excel', 'État du stock, historique, entrées, sorties et alertes : des rapports mis en forme, sur la période de votre choix.'],
            ],
            parcours: 'Le parcours d’un produit',
            etapes: [
                ['Commande', 'Le gestionnaire commande auprès du fournisseur.'],
                ['Expédition', 'Le fournisseur confirme et annonce la date de livraison.'],
                ['Réception', 'Le stock augmente et la facture est générée.'],
                ['Suivi', 'Sorties, alertes et rapports restent à jour.'],
            ],
        },
        communaute: {
            surtitre: 'Communauté',
            titre: 'Une plateforme, trois espaces',
            intro: 'Chaque utilisateur accède uniquement aux fonctions de son rôle, dans une interface adaptée à son travail.',
            vedette: 'Au cœur du stock',
            acceder: 'Accéder à mon espace',
            roles: [
                ['Administrateur', 'Supervise la plateforme et les accès.', ['Gestion des comptes et des rôles', 'Accès à l’ensemble des modules', 'Activation et désactivation des utilisateurs']],
                ['Gestionnaire de stock', 'Fait vivre le stock au quotidien.', ['Entrées, sorties et historique', 'Commandes et réceptions', 'Alertes et rapports Excel']],
                ['Fournisseur', 'Collabore avec TechnoPlus en toute transparence.', ['Suivi des commandes reçues', 'Confirmation des expéditions', 'Factures et paiements']],
            ],
            bandeauTitre: 'Vous êtes fournisseur de TechnoPlus ?',
            bandeauTexte: 'Suivez vos commandes, confirmez vos expéditions et consultez vos factures depuis votre espace dédié.',
            bandeauBouton: 'Ouvrir l’espace fournisseur',
        },
        aide: {
            surtitre: 'Aide',
            titre: 'Questions fréquentes',
            intro: 'Les réponses aux questions les plus courantes. Pour le reste, l’assistant est là.',
            faq: [
                ['Comment obtenir un compte ?', 'Les comptes sont créés par l’administrateur de TechnoPlus, qui attribue à chacun son rôle : administrateur, gestionnaire de stock ou fournisseur.'],
                ['J’ai oublié mon mot de passe, que faire ?', 'Contactez l’administrateur : il peut définir un nouveau mot de passe. Vous pourrez ensuite le personnaliser depuis « Mon profil ».'],
                ['Comment les alertes sont-elles déclenchées ?', 'Un produit passe en alerte dès que sa quantité devient inférieure ou égale à son seuil minimum. Il apparaît alors dans la page Alertes et une notification est envoyée.'],
                ['Peut-on sortir plus que le stock disponible ?', 'Non. La quantité est vérifiée avant chaque sortie : le stock ne peut jamais devenir négatif.'],
                ['Mes données sont-elles protégées ?', 'Les mots de passe sont chiffrés, les accès sont contrôlés selon le rôle, la session expire après 30 minutes d’inactivité et l’accès est bloqué après 5 tentatives de connexion échouées.'],
            ],
            carteTitre: 'Une question précise ?',
            carteTexte: 'L’assistant répond instantanément aux questions sur la connexion, les rôles, les alertes, les commandes et les exports.',
            carteBouton: 'Discuter avec l’assistant',
        },
        cta: { titre: 'Prêt à reprendre le contrôle de votre stock ?', texte: 'Connectez-vous pour retrouver votre tableau de bord, vos alertes et vos commandes.' },
        pied: {
            texte: 'La plateforme de gestion de stock de TechnoPlus, distributeur de matériel informatique à Casablanca.',
            navigation: 'Navigation', espaces: 'Espaces', contact: 'Contact',
            adresse: 'Casablanca, Maroc', horaires: 'Du lundi au vendredi, 9 h – 18 h',
            droits: 'Tous droits réservés.', credit: 'Projet réalisé par le Groupe 5 · Ingénierie informatique et réseaux', haut: 'Retour en haut',
        },
        assistant: {
            bulle: 'Besoin d’aide ?', titre: 'Assistant TechnoPlus', statut: 'Réponses instantanées',
            ouvrir: 'Ouvrir l’assistant', fermer: 'Fermer l’assistant', envoyer: 'Envoyer', placeholder: 'Écrivez votre question…',
            bienvenue: 'Bonjour ! Je suis l’assistant de TechnoPlus. Posez-moi une question sur la plateforme ou choisissez une suggestion ci-dessous.',
            suggestions: ['Comment me connecter ?', 'Quels sont les rôles ?', 'Comment marchent les alertes ?', 'Comment exporter un rapport ?'],
            inconnu: 'Je n’ai pas de réponse précise à cette question. Essayez avec des mots comme « connexion », « rôle », « alerte », « commande » ou « export », ou contactez l’administrateur.',
            reponses: [
                [['oubli', 'perdu', 'reinitialis'], 'Contactez l’administrateur : il peut définir un nouveau mot de passe depuis la gestion des utilisateurs. Vous pourrez ensuite le changer dans « Mon profil ».'],
                [['connect', 'connexion', 'identifiant', 'mot de passe', 'compte', 'acceder', 'login'], 'Cliquez sur « Se connecter » en haut à droite, puis saisissez l’e-mail et le mot de passe fournis par l’administrateur. Vous arrivez directement dans l’espace de votre rôle.\nAprès 5 tentatives échouées, l’accès est bloqué pendant 15 minutes.'],
                [['role', 'admin', 'gestionnaire', 'droit', 'permission', 'espace'], 'Il existe trois rôles :\n• l’administrateur gère les comptes et les accès ;\n• le gestionnaire de stock gère les produits, les mouvements, les commandes et les rapports ;\n• le fournisseur suit ses commandes, ses factures et ses paiements.'],
                [['alerte', 'seuil', 'rupture', 'faible', 'minimum'], 'Un produit passe en alerte dès que sa quantité est inférieure ou égale à son seuil minimum. Il apparaît dans la page « Alertes », un compteur s’affiche dans le menu et une notification est envoyée aux gestionnaires.'],
                [['export', 'excel', 'rapport', 'xlsx', 'telecharg'], 'Ouvrez « Export Excel », choisissez le type de rapport (état du stock, mouvements, entrées, sorties ou alertes) et la période, puis cliquez sur « Exporter Excel ». Le fichier .xlsx se télécharge aussitôt.'],
                [['commande', 'fournisseur', 'livraison', 'facture', 'paiement', 'expedi'], 'Le gestionnaire crée la commande, le fournisseur la confirme puis l’expédie depuis son espace. À la réception, le stock est mis à jour automatiquement et la facture est générée ; les paiements s’enregistrent ensuite sur la commande.'],
                [['entree', 'sortie', 'mouvement', 'stock', 'historique', 'quantite'], 'Chaque entrée augmente le stock et chaque sortie le diminue. Une sortie supérieure au stock disponible est refusée, et tous les mouvements restent visibles dans l’historique avec leur auteur.'],
                [['securi', 'donnee', 'protege', 'chiffr', 'session'], 'Les mots de passe sont chiffrés, chaque page vérifie le rôle de l’utilisateur, la session expire après 30 minutes d’inactivité et l’accès est bloqué après 5 échecs de connexion.'],
                [['bonjour', 'salut', 'hello', 'bonsoir', 'coucou'], 'Bonjour ! Comment puis-je vous aider ?'],
                [['merci', 'parfait', 'super'], 'Avec plaisir ! N’hésitez pas si vous avez une autre question.'],
            ],
        },
    },
    en: {
        titrePage: 'Home',
        nav: { accueil: 'Home', apropos: 'About', services: 'Services', communaute: 'Community', aide: 'Help' },
        menu: 'Open menu',
        langue: 'Language',
        seConnecter: 'Sign in',
        connexion: 'Sign in',
        choisirEspace: 'Choose your workspace',
        espaces: {
            gestionnaire: ['Stock manager workspace', 'Stock, orders and reports'],
            fournisseur: ['Supplier workspace', 'Orders, invoices and payments'],
            administrateur: ['Administrator workspace', 'Accounts, roles and oversight'],
        },
        accesAdmin: 'Administrator access',
        monEspace: 'My workspace',
        badge: 'Smart inventory management',
        titreA: 'Your IT equipment,',
        titreB: 'perfectly under control',
        sousTitre: 'Centralise your products, track every movement and anticipate stock-outs with a clear and efficient platform.',
        decouvrir: 'Explore our services',
        atouts: ['Role-based secure access', 'Real-time stock levels', 'One-click Excel reports'],
        categories: ['Desktop setups', 'Laptops', 'Monitors', 'Peripherals', 'Networking', 'Printers'],
        carrousel: { precedent: 'Previous category', suivant: 'Next category', glisser: 'Drag to rotate', afficher: 'Show', libelle: 'Equipment categories' },
        defiler: 'Scroll',
        apropos: {
            surtitre: 'About',
            titre: 'The IT partner of Casablanca businesses',
            texte1: 'TechnoPlus sells IT equipment: computers, monitors, peripherals, networking gear and printers. To serve its customers without stock-outs, the company relies on a tailor-made inventory management platform.',
            texte2: 'Every stock entry, every exit and every supplier order is recorded together with the user who entered it. Teams always know what is available, what is missing and what is on its way.',
            points: ['A single catalogue for every product', 'Alerts as soon as a threshold is reached', 'A dedicated workspace for each supplier'],
            stats: [[3, '', 'role-based workspaces'], [5, '', 'ready-to-use Excel reports'], [15, '', 'business rules enforced'], [100, ' %', 'online, nothing to install']],
        },
        services: {
            surtitre: 'Services',
            titre: 'Everything you need to run your inventory',
            intro: 'Tools designed for the daily work of stock managers: easy to learn, reliable over time.',
            elements: [
                ['Product catalogue', 'Unique references, categories, purchase and sale prices, alert thresholds: a complete catalogue with search and filters.'],
                ['Stock in and out', 'Stock is recalculated with every validated movement. An exit larger than the available stock is automatically rejected.'],
                ['Stock alerts', 'Products below their minimum threshold are flagged immediately, with direct access to replenishment.'],
                ['Supplier orders', 'Create orders, follow every step until delivery, receive goods into stock automatically and generate invoices.'],
                ['Dashboard', 'Key indicators, stock value, movement charts and breakdown by category at a glance.'],
                ['Excel export', 'Stock status, history, entries, exits and alerts: formatted reports for the period of your choice.'],
            ],
            parcours: 'The journey of a product',
            etapes: [
                ['Order', 'The stock manager orders from the supplier.'],
                ['Shipping', 'The supplier confirms and announces the delivery date.'],
                ['Receiving', 'Stock increases and the invoice is generated.'],
                ['Tracking', 'Exits, alerts and reports stay up to date.'],
            ],
        },
        communaute: {
            surtitre: 'Community',
            titre: 'One platform, three workspaces',
            intro: 'Each user only reaches the features of their role, in an interface designed for their work.',
            vedette: 'At the heart of stock',
            acceder: 'Open my workspace',
            roles: [
                ['Administrator', 'Oversees the platform and access rights.', ['Accounts and roles management', 'Access to every module', 'User activation and deactivation']],
                ['Stock manager', 'Keeps the inventory running every day.', ['Entries, exits and history', 'Orders and receiving', 'Alerts and Excel reports']],
                ['Supplier', 'Works with TechnoPlus with full transparency.', ['Tracking of received orders', 'Shipping confirmation', 'Invoices and payments']],
            ],
            bandeauTitre: 'Are you a TechnoPlus supplier?',
            bandeauTexte: 'Track your orders, confirm your shipments and view your invoices from your dedicated workspace.',
            bandeauBouton: 'Open the supplier workspace',
        },
        aide: {
            surtitre: 'Help',
            titre: 'Frequently asked questions',
            intro: 'Answers to the most common questions. For anything else, the assistant is here.',
            faq: [
                ['How do I get an account?', 'Accounts are created by the TechnoPlus administrator, who assigns each person a role: administrator, stock manager or supplier.'],
                ['I forgot my password, what should I do?', 'Contact the administrator, who can set a new password. You can then change it from “My profile”.'],
                ['How are alerts triggered?', 'A product goes on alert as soon as its quantity is lower than or equal to its minimum threshold. It then appears on the Alerts page and a notification is sent.'],
                ['Can I remove more than the available stock?', 'No. The quantity is checked before every exit: stock can never become negative.'],
                ['Is my data protected?', 'Passwords are hashed, access is checked by role, sessions expire after 30 minutes of inactivity and access is locked after 5 failed sign-in attempts.'],
            ],
            carteTitre: 'A specific question?',
            carteTexte: 'The assistant instantly answers questions about signing in, roles, alerts, orders and exports.',
            carteBouton: 'Chat with the assistant',
        },
        cta: { titre: 'Ready to take back control of your inventory?', texte: 'Sign in to find your dashboard, your alerts and your orders.' },
        pied: {
            texte: 'The inventory management platform of TechnoPlus, IT equipment distributor in Casablanca.',
            navigation: 'Navigation', espaces: 'Workspaces', contact: 'Contact',
            adresse: 'Casablanca, Morocco', horaires: 'Monday to Friday, 9 am – 6 pm',
            droits: 'All rights reserved.', credit: 'Project by Group 5 · Computer and network engineering', haut: 'Back to top',
        },
        assistant: {
            bulle: 'Need help?', titre: 'TechnoPlus assistant', statut: 'Instant answers',
            ouvrir: 'Open the assistant', fermer: 'Close the assistant', envoyer: 'Send', placeholder: 'Type your question…',
            bienvenue: 'Hello! I am the TechnoPlus assistant. Ask me a question about the platform or pick a suggestion below.',
            suggestions: ['How do I sign in?', 'What are the roles?', 'How do alerts work?', 'How do I export a report?'],
            inconnu: 'I don’t have a precise answer to that. Try words such as “sign in”, “role”, “alert”, “order” or “export”, or contact the administrator.',
            reponses: [
                [['forgot', 'lost', 'reset'], 'Contact the administrator, who can set a new password from user management. You can then change it in “My profile”.'],
                [['sign', 'login', 'log in', 'password', 'account', 'access'], 'Click “Sign in” at the top right, then enter the email and password provided by the administrator. You land directly in your role’s workspace.\nAfter 5 failed attempts, access is locked for 15 minutes.'],
                [['role', 'admin', 'manager', 'right', 'permission', 'workspace'], 'There are three roles:\n• the administrator manages accounts and access;\n• the stock manager handles products, movements, orders and reports;\n• the supplier follows their orders, invoices and payments.'],
                [['alert', 'threshold', 'stock-out', 'low', 'minimum'], 'A product goes on alert as soon as its quantity is lower than or equal to its minimum threshold. It appears on the “Alerts” page, a counter shows in the menu and stock managers are notified.'],
                [['export', 'excel', 'report', 'xlsx', 'download'], 'Open “Excel export”, choose the report type (stock status, movements, entries, exits or alerts) and the period, then click “Export Excel”. The .xlsx file downloads right away.'],
                [['order', 'supplier', 'delivery', 'invoice', 'payment', 'ship'], 'The stock manager creates the order, the supplier confirms and ships it from their workspace. On receipt, stock is updated automatically and the invoice is generated; payments are then recorded on the order.'],
                [['entry', 'exit', 'movement', 'stock', 'history', 'quantity'], 'Every entry increases stock and every exit decreases it. An exit larger than the available stock is rejected, and every movement stays visible in the history with its author.'],
                [['secur', 'data', 'protect', 'hash', 'session'], 'Passwords are hashed, every page checks the user’s role, sessions expire after 30 minutes of inactivity and access is locked after 5 failed sign-ins.'],
                [['hello', 'hi', 'hey', 'good morning'], 'Hello! How can I help you?'],
                [['thank', 'great', 'perfect'], 'You’re welcome! Feel free to ask another question.'],
            ],
        },
    },
};

const ICONES_SERVICES = ['bi-box-seam', 'bi-arrow-left-right', 'bi-bell', 'bi-truck', 'bi-graph-up-arrow', 'bi-file-earmark-spreadsheet'];
const ICONES_ROLES = ['bi-shield-lock', 'bi-boxes', 'bi-buildings'];
const SECTIONS = ['accueil', 'apropos', 'services', 'communaute', 'aide'];
/** Pages de connexion de chaque espace ; l'administrateur a son propre accès, hors du menu « Connexion ». */
const CONNEXION = { gestionnaire: '#/connexion/gestionnaire', fournisseur: '#/connexion/fournisseur', administrateur: '#/admin' };
const ROLES_ESPACES = ['administrateur', 'gestionnaire', 'fournisseur'];
const ICONES_ESPACES = { gestionnaire: 'bi-boxes', fournisseur: 'bi-truck', administrateur: 'bi-shield-lock' };

let langue = localStorage.getItem('tp-langue') === 'en' ? 'en' : 'fr';
let arreterPagePrecedente = null;

/* ------------------------------------------------------------------ Illustrations (SVG) */

function touches(x0, y0, colonnes, rangees, pas, largeur, hauteur, couleur) {
    const resultat = [];
    for (let r = 0; r < rangees; r++) {
        for (let c = 0; c < colonnes; c++) {
            const teinte = typeof couleur === 'function' ? couleur(c, r) : couleur;
            resultat.push(html`<rect x="${x0 + c * pas}" y="${y0 + r * (hauteur + 2)}" width="${largeur}" height="${hauteur}" rx="1.2" fill="${teinte}"/>`);
        }
    }
    return resultat;
}

const OMBRE = html`<ellipse cx="120" cy="190" rx="100" ry="6" fill="#0b1540" opacity=".16"/>`;

const ILLUSTRATIONS = [
    // Poste complet : écran, clavier rétroéclairé, souris
    () => html`<svg viewBox="0 0 240 200" aria-hidden="true" focusable="false">
        <defs>
            <linearGradient id="aI1" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#0f2f66"/><stop offset=".55" stop-color="#1a7fb5"/><stop offset="1" stop-color="#081534"/></linearGradient>
            <radialGradient id="aI1b" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#ff3d5a"/><stop offset=".6" stop-color="#b3124a" stop-opacity=".55"/><stop offset="1" stop-color="#b3124a" stop-opacity="0"/></radialGradient>
        </defs>
        ${OMBRE}
        <rect x="24" y="14" width="192" height="118" rx="9" fill="#14161c"/>
        <rect x="30" y="20" width="180" height="106" rx="5" fill="url(#aI1)"/>
        <ellipse cx="160" cy="80" rx="56" ry="32" fill="url(#aI1b)"/>
        <circle cx="72" cy="54" r="19" fill="#bfe6ff" opacity=".25"/><circle cx="72" cy="54" r="9" fill="#eaf7ff" opacity=".55"/>
        <g fill="#fff"><circle cx="110" cy="34" r="1.2"/><circle cx="134" cy="46" r=".9"/><circle cx="190" cy="32" r="1.1"/><circle cx="48" cy="90" r=".9"/><circle cx="96" cy="70" r=".8"/></g>
        <path d="M30 104 L66 84 L92 98 L128 76 L168 100 L210 86 V126 H30Z" fill="#06102a" opacity=".6"/>
        <path d="M108 132h24l5 20h-34z" fill="#2b2f38"/>
        <rect x="88" y="150" width="64" height="6" rx="3" fill="#3b404c"/>
        <rect x="30" y="162" width="146" height="24" rx="5" fill="#16181e"/>
        ${touches(34, 165, 13, 3, 10.8, 8.8, 4.6, (c, r) => `hsl(${(c * 26 + r * 30) % 360}, 90%, 62%)`)}
        <path d="M196 162c9 0 14 6 14 13v3c0 6-5 9-14 9s-14-3-14-9v-3c0-7 5-13 14-13z" fill="#1b1d23"/>
        <line x1="196" y1="164" x2="196" y2="172" stroke="#5ee0ff" stroke-width="1.6"/>
    </svg>`,
    // Ordinateur portable
    () => html`<svg viewBox="0 0 240 200" aria-hidden="true" focusable="false">
        <defs>
            <linearGradient id="aI2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#eef1f6"/><stop offset="1" stop-color="#aab2bf"/></linearGradient>
            <linearGradient id="aI2b" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#20242c"/><stop offset="1" stop-color="#05060a"/></linearGradient>
        </defs>
        ${OMBRE}
        <rect x="48" y="22" width="144" height="108" rx="9" fill="#c4cad4"/>
        <rect x="54" y="28" width="132" height="96" rx="4" fill="url(#aI2b)"/>
        <path d="M54 28h66L86 124H54z" fill="#fff" opacity=".05"/>
        <circle cx="120" cy="25" r="1.3" fill="#3a3f4a"/>
        <path d="M22 130h196l-9 32a6 6 0 0 1-6 4H37a6 6 0 0 1-6-4z" fill="url(#aI2)"/>
        <rect x="38" y="135" width="164" height="17" rx="2" fill="#2d3139"/>
        ${touches(41, 137, 14, 2, 11.3, 9.4, 5.6, '#4a4f59')}
        <rect x="94" y="155" width="52" height="7" rx="2" fill="#cdd3dc"/>
        <path d="M22 130h196" stroke="#f4f6f9" stroke-width="2"/>
    </svg>`,
    // Écran incurvé
    () => html`<svg viewBox="0 0 240 200" aria-hidden="true" focusable="false">
        <defs><linearGradient id="aI3" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ff9a5a"/><stop offset=".45" stop-color="#e2547c"/><stop offset="1" stop-color="#3b1f6e"/></linearGradient></defs>
        ${OMBRE}
        <path d="M12 34 Q120 16 228 34 V130 Q120 117 12 130Z" fill="#14161c"/>
        <path d="M18 39 Q120 22 222 39 V125 Q120 112 18 125Z" fill="url(#aI3)"/>
        <circle cx="120" cy="70" r="17" fill="#ffd27a" opacity=".92"/>
        <path d="M18 100 Q58 78 92 95 T152 88 T222 97 V125 Q120 112 18 125Z" fill="#2a1450" opacity=".85"/>
        <path d="M18 112 Q80 96 130 108 T222 106 V125 Q120 112 18 125Z" fill="#170b33"/>
        <path d="M108 126h24l7 28h-38z" fill="#2b2f38"/>
        <path d="M82 154h76l7 9H75z" fill="#3b404c"/>
    </svg>`,
    // Périphériques : casque, clavier, souris
    () => html`<svg viewBox="0 0 240 200" aria-hidden="true" focusable="false">
        ${OMBRE}
        <path d="M68 96a52 52 0 0 1 104 0" fill="none" stroke="#1d2028" stroke-width="10" stroke-linecap="round"/>
        <rect x="54" y="86" width="28" height="42" rx="12" fill="#1d2028"/>
        <rect x="158" y="86" width="28" height="42" rx="12" fill="#1d2028"/>
        <rect x="76" y="94" width="5" height="26" rx="2.5" fill="#5ee0ff"/>
        <rect x="159" y="94" width="5" height="26" rx="2.5" fill="#5ee0ff"/>
        <rect x="20" y="142" width="156" height="42" rx="7" fill="#1a1c22"/>
        ${touches(25, 146, 13, 4, 11.6, 9.6, 6.4, (c, r) => (c === 12 && r < 2) || (r === 3 && c > 3 && c < 9) ? '#6f8cff' : '#3b404b')}
        <path d="M206 138c10 0 16 8 16 18v8c0 11-7 18-16 18s-16-7-16-18v-8c0-10 6-18 16-18z" fill="#1a1c22"/>
        <line x1="206" y1="140" x2="206" y2="152" stroke="#4a4f59" stroke-width="1.6"/>
        <circle cx="206" cy="166" r="2.2" fill="#5ee0ff"/>
    </svg>`,
    // Réseau : routeur Wi-Fi
    () => html`<svg viewBox="0 0 240 200" aria-hidden="true" focusable="false">
        ${OMBRE}
        <g fill="none" stroke="#2f6bff" stroke-linecap="round" stroke-width="7">
            <path d="M94 72a38 38 0 0 1 52 0" opacity=".95"/>
            <path d="M78 56a60 60 0 0 1 84 0" opacity=".6"/>
            <path d="M62 40a82 82 0 0 1 116 0" opacity=".3"/>
        </g>
        <circle cx="120" cy="86" r="7" fill="#2f6bff"/>
        <rect x="50" y="74" width="7" height="60" rx="3.5" fill="#1d2028" transform="rotate(-14 53 134)"/>
        <rect x="183" y="74" width="7" height="60" rx="3.5" fill="#1d2028" transform="rotate(14 186 134)"/>
        <rect x="30" y="128" width="180" height="44" rx="11" fill="#1d2028"/>
        <rect x="30" y="128" width="180" height="11" rx="5.5" fill="#2d313b"/>
        ${[0, 1, 2, 3, 4, 5].map((i) => html`<circle cx="${54 + i * 15}" cy="156" r="3.4" fill="${i % 3 === 2 ? '#5ee0ff' : '#34d399'}"/>`)}
        ${[0, 1, 2].map((i) => html`<rect x="${150 + i * 15}" y="150" width="11" height="10" rx="1.5" fill="#0e1014"/>`)}
    </svg>`,
    // Imprimante
    () => html`<svg viewBox="0 0 240 200" aria-hidden="true" focusable="false">
        ${OMBRE}
        <rect x="76" y="22" width="88" height="66" rx="3" fill="#ffffff"/>
        <g stroke="#c9d1de" stroke-width="3.5" stroke-linecap="round"><path d="M90 40h60M90 51h46M90 62h54"/></g>
        <rect x="30" y="80" width="180" height="66" rx="13" fill="#2b2f38"/>
        <rect x="30" y="80" width="180" height="17" rx="8.5" fill="#3b404c"/>
        <rect x="150" y="106" width="44" height="15" rx="3.5" fill="#11141a"/>
        <circle cx="159" cy="113.5" r="3.2" fill="#34d399"/>
        <rect x="168" y="111" width="20" height="5" rx="2" fill="#2f6bff" opacity=".7"/>
        <rect x="62" y="136" width="116" height="7" rx="3.5" fill="#0e1014"/>
        <path d="M68 140h104l9 34H59z" fill="#ffffff"/>
        <rect x="80" y="150" width="34" height="14" rx="2" fill="#6f8cff"/>
        <g stroke="#c9d1de" stroke-width="3" stroke-linecap="round"><path d="M122 153h36M122 161h28"/></g>
    </svg>`,
];

const ROBOT = (classe = '') => html`<svg class="${classe}" viewBox="0 0 64 64" aria-hidden="true" focusable="false">
    <line x1="32" y1="9" x2="32" y2="16" stroke="#cfd8f0" stroke-width="2.6" stroke-linecap="round"/>
    <circle cx="32" cy="7.5" r="3.4" fill="#5ee0ff"/>
    <rect x="8.5" y="26" width="6.5" height="15" rx="3.2" fill="#9fb0d8"/>
    <rect x="49" y="26" width="6.5" height="15" rx="3.2" fill="#9fb0d8"/>
    <rect x="13" y="15" width="38" height="34" rx="13" fill="#eef2fb"/>
    <rect x="18" y="22" width="28" height="18" rx="8" fill="#16224f"/>
    <circle class="a-oeil" cx="26" cy="31" r="3.3" fill="#5ee0ff"/>
    <circle class="a-oeil" cx="38" cy="31" r="3.3" fill="#5ee0ff"/>
    <path d="M27 44.5h10" stroke="#9fb0d8" stroke-width="2.6" stroke-linecap="round"/>
    <path d="M17 51c4 8 26 8 30 0z" fill="#c7d3ee"/>
</svg>`;

/* ------------------------------------------------------------------ Gabarit */

function etoiles() {
    const liste = [];
    for (let i = 0; i < 90; i++) {
        const taille = (Math.random() * 1.8 + .6).toFixed(1);
        liste.push(html`<span class="a-etoile" style="left:${(Math.random() * 100).toFixed(2)}%;top:${(Math.random() * 100).toFixed(2)}%;width:${taille}px;height:${taille}px;--delai:${(Math.random() * 5).toFixed(2)}s;--duree:${(3 + Math.random() * 4).toFixed(2)}s"></span>`);
    }
    return liste;
}

function gabarit(T, connecte) {
    const boutonEspace = connecte
        ? html`<a href="#${session.accueil}" class="a-btn a-btn-creme a-btn-petit"><i class="bi bi-grid-1x2"></i><span>${T.monEspace}</span></a>`
        : html`<div class="a-connexion">
            <button type="button" class="a-btn a-btn-creme a-btn-petit" data-connexion-menu aria-haspopup="true" aria-expanded="false">
                <i class="bi bi-box-arrow-in-right"></i><span>${T.connexion}</span><i class="bi bi-chevron-down a-chevron"></i>
            </button>
            <div class="a-connexion-menu" role="menu">
                <div class="a-connexion-titre">${T.choisirEspace}</div>
                ${['gestionnaire', 'fournisseur'].map((cle) => html`<a href="${CONNEXION[cle]}" role="menuitem">
                    <i class="bi ${ICONES_ESPACES[cle]}"></i><span><strong>${T.espaces[cle][0]}</strong><small>${T.espaces[cle][1]}</small></span>
                </a>`)}
            </div>
        </div>`;
    const lienEspace = connecte ? `#${session.accueil}` : '#/connexion';
    /** Lien vers l'espace d'un rôle : son espace si l'on est connecté, sinon sa page de connexion. */
    const lienRole = (cle) => (connecte ? `#${session.accueil}` : CONNEXION[cle]);

    return html`<div class="a-page">
    <div class="a-etoiles" aria-hidden="true">
        ${etoiles()}
        <div class="a-lueur" style="width:520px;height:520px;right:-120px;top:-80px;background:#2440b8"></div>
        <div class="a-lueur" style="width:420px;height:420px;left:-160px;top:55%;background:#1c2f8a;opacity:.35"></div>
    </div>

    <header class="a-entete">
        <div class="a-conteneur">
            <button type="button" class="a-logo" data-section="accueil" aria-label="${NOM_APPLICATION} — ${T.nav.accueil}">
                <i class="bi bi-cpu"></i><span>${NOM_APPLICATION}</span>
            </button>
            <nav class="a-nav" aria-label="Navigation principale">
                ${SECTIONS.map((id) => html`<button type="button" data-section="${id}" data-nav="${id}">${T.nav[id]}</button>`)}
            </nav>
            <div class="a-outils">
                <select class="a-langue" aria-label="${T.langue}" data-langue>
                    <option value="fr" ${langue === 'fr' ? 'selected' : ''}>FR</option>
                    <option value="en" ${langue === 'en' ? 'selected' : ''}>EN</option>
                </select>
                ${boutonEspace}
                <button type="button" class="a-burger" data-menu aria-label="${T.menu}" aria-expanded="false"><i class="bi bi-list"></i></button>
            </div>
        </div>
    </header>

    <main>
        <section class="a-hero" id="accueil" data-section-id="accueil">
            <div class="a-conteneur">
                <div class="a-hero-texte">
                    <span class="a-badge a-revele"><i class="bi bi-stars"></i>${T.badge}</span>
                    <h1 class="a-titre a-revele" style="--d:.1s">${T.titreA} <em>${T.titreB}</em></h1>
                    <p class="a-sous-titre a-revele" style="--d:.2s">${T.sousTitre}</p>
                    <div class="a-actions a-revele" style="--d:.3s">
                        <a href="${lienEspace}" class="a-btn a-btn-creme"><i class="bi ${connecte ? 'bi-grid-1x2' : 'bi-box-arrow-in-right'}"></i>${connecte ? T.monEspace : T.seConnecter}</a>
                        <button type="button" class="a-btn a-btn-contour" data-section="services">${T.decouvrir}</button>
                    </div>
                    <ul class="a-atouts a-revele" style="--d:.4s">
                        <li><i class="bi bi-shield-check"></i>${T.atouts[0]}</li>
                        <li><i class="bi bi-lightning-charge"></i>${T.atouts[1]}</li>
                        <li><i class="bi bi-file-earmark-excel"></i>${T.atouts[2]}</li>
                    </ul>
                </div>

                <div class="a-visuel a-revele" style="--d:.25s">
                    <div class="a-scene" tabindex="0" role="region" aria-roledescription="carrousel" aria-label="${T.carrousel.libelle}" style="--pas:${360 / ILLUSTRATIONS.length}deg">
                        <span class="a-glisser"><i class="bi bi-arrows-move me-1"></i>${T.carrousel.glisser}</span>
                        <div class="a-orbite" aria-hidden="true"></div>
                        <div class="a-anneau">
                            ${ILLUSTRATIONS.map((dessin, i) => html`<figure class="a-carte" style="--i:${i}" aria-label="${T.categories[i]}">
                                ${dessin()}
                                <figcaption>${T.categories[i]}</figcaption>
                            </figure>`)}
                        </div>
                        <div class="a-commandes">
                            <button type="button" class="a-rond" data-precedent aria-label="${T.carrousel.precedent}"><i class="bi bi-chevron-left"></i></button>
                            <div class="a-points">
                                ${T.categories.map((nom, i) => html`<button type="button" data-point="${i}" aria-label="${T.carrousel.afficher} : ${nom}"></button>`)}
                            </div>
                            <button type="button" class="a-rond" data-suivant aria-label="${T.carrousel.suivant}"><i class="bi bi-chevron-right"></i></button>
                        </div>
                    </div>
                </div>
            </div>
            <button type="button" class="a-defiler" data-section="apropos"><span class="a-souris"></span>${T.defiler}</button>
        </section>

        <section class="a-section" id="apropos" data-section-id="apropos">
            <div class="a-conteneur a-apropos">
                <div class="a-revele">
                    <span class="a-surtitre">${T.apropos.surtitre}</span>
                    <h2 class="a-h2">${T.apropos.titre}</h2>
                    <p>${T.apropos.texte1}</p>
                    <p>${T.apropos.texte2}</p>
                    <ul class="a-liste">${T.apropos.points.map((p) => html`<li><i class="bi bi-check2"></i>${p}</li>`)}</ul>
                </div>
                <div class="a-stats">
                    ${T.apropos.stats.map(([n, suffixe, libelle], i) => html`<div class="a-stat a-verre a-revele" style="--d:${i * .1}s">
                        <strong data-compteur="${n}" data-suffixe="${suffixe}">0${suffixe}</strong><span>${libelle}</span>
                    </div>`)}
                </div>
            </div>
        </section>

        <section class="a-section" id="services" data-section-id="services">
            <div class="a-conteneur">
                <div class="a-entete-section a-revele">
                    <span class="a-surtitre">${T.services.surtitre}</span>
                    <h2 class="a-h2">${T.services.titre}</h2>
                    <p class="a-intro">${T.services.intro}</p>
                </div>
                <div class="a-grille">
                    ${T.services.elements.map(([titre, texte], i) => html`<article class="a-service a-verre a-revele" style="--d:${(i % 3) * .1}s">
                        <div class="a-icone"><i class="bi ${ICONES_SERVICES[i]}"></i></div>
                        <h3>${titre}</h3><p>${texte}</p>
                    </article>`)}
                </div>
                <div class="a-parcours a-verre a-revele">
                    <h3>${T.services.parcours}</h3>
                    <ol class="a-etapes">
                        ${T.services.etapes.map(([titre, texte], i) => html`<li class="a-etape"><b>${i + 1}</b><strong>${titre}</strong><span>${texte}</span></li>`)}
                    </ol>
                </div>
            </div>
        </section>

        <section class="a-section" id="communaute" data-section-id="communaute">
            <div class="a-conteneur">
                <div class="a-entete-section a-revele">
                    <span class="a-surtitre">${T.communaute.surtitre}</span>
                    <h2 class="a-h2">${T.communaute.titre}</h2>
                    <p class="a-intro">${T.communaute.intro}</p>
                </div>
                <div class="a-roles">
                    ${T.communaute.roles.map(([titre, texte, points], i) => html`<article class="a-role a-verre a-revele ${i === 1 ? 'vedette' : ''}" style="--d:${i * .1}s">
                        ${i === 1 ? html`<span class="a-etiquette">${T.communaute.vedette}</span>` : ''}
                        <i class="bi ${ICONES_ROLES[i]}"></i>
                        <h3>${titre}</h3><p>${texte}</p>
                        <ul>${points.map((p) => html`<li><i class="bi bi-check-circle"></i><span>${p}</span></li>`)}</ul>
                        <a href="${lienRole(ROLES_ESPACES[i])}" class="a-btn ${i === 1 ? 'a-btn-creme' : 'a-btn-contour'}">${T.communaute.acceder}<i class="bi bi-arrow-right"></i></a>
                    </article>`)}
                </div>
                <div class="a-bandeau a-verre a-revele">
                    <i class="bi bi-truck"></i>
                    <div><h3>${T.communaute.bandeauTitre}</h3><p>${T.communaute.bandeauTexte}</p></div>
                    <a href="${lienRole('fournisseur')}" class="a-btn a-btn-contour">${T.communaute.bandeauBouton}<i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </section>

        <section class="a-section" id="aide" data-section-id="aide">
            <div class="a-conteneur">
                <div class="a-entete-section a-revele">
                    <span class="a-surtitre">${T.aide.surtitre}</span>
                    <h2 class="a-h2">${T.aide.titre}</h2>
                    <p class="a-intro">${T.aide.intro}</p>
                </div>
                <div class="a-aide">
                    <div class="a-faq">
                        ${T.aide.faq.map(([question, reponse], i) => html`<details class="a-verre a-revele" style="--d:${i * .06}s" ${i === 0 ? 'open' : ''}>
                            <summary>${question}<i class="bi bi-plus-lg"></i></summary>
                            <p>${reponse}</p>
                        </details>`)}
                    </div>
                    <aside class="a-carte-aide a-verre a-revele" style="--d:.15s">
                        ${ROBOT('a-robot-grand')}
                        <h3>${T.aide.carteTitre}</h3>
                        <p>${T.aide.carteTexte}</p>
                        <button type="button" class="a-btn a-btn-creme" data-assistant-ouvrir><i class="bi bi-chat-dots"></i>${T.aide.carteBouton}</button>
                    </aside>
                </div>
            </div>
        </section>

        <section class="a-section">
            <div class="a-conteneur">
                <div class="a-cta a-revele">
                    <h2 class="a-h2">${T.cta.titre}</h2>
                    <p>${T.cta.texte}</p>
                    <a href="${lienEspace}" class="a-btn a-btn-creme"><i class="bi ${connecte ? 'bi-grid-1x2' : 'bi-box-arrow-in-right'}"></i>${connecte ? T.monEspace : T.seConnecter}</a>
                </div>
            </div>
        </section>
    </main>

    <footer class="a-pied">
        <div class="a-conteneur">
            <div class="a-pied-grille">
                <div>
                    <button type="button" class="a-logo" data-section="accueil"><i class="bi bi-cpu"></i><span>${NOM_APPLICATION}</span></button>
                    <p>${T.pied.texte}</p>
                </div>
                <div>
                    <h4>${T.pied.navigation}</h4>
                    <ul>${SECTIONS.map((id) => html`<li><button type="button" data-section="${id}">${T.nav[id]}</button></li>`)}</ul>
                </div>
                <div>
                    <h4>${T.pied.espaces}</h4>
                    <ul>${ROLES_ESPACES.map((cle) => html`<li><a href="${lienRole(cle)}"><i class="bi ${ICONES_ESPACES[cle]}"></i>${T.espaces[cle][0]}</a></li>`)}</ul>
                </div>
                <div>
                    <h4>${T.pied.contact}</h4>
                    <ul>
                        <li><i class="bi bi-geo-alt"></i>${T.pied.adresse}</li>
                        <li><i class="bi bi-envelope"></i>contact@technoplus.ma</li>
                        <li><i class="bi bi-clock"></i>${T.pied.horaires}</li>
                    </ul>
                </div>
            </div>
            <div class="a-pied-bas">
                <span>© ${new Date().getFullYear()} ${NOM_APPLICATION}. ${T.pied.droits} ${T.pied.credit}</span>
                <a href="${CONNEXION.administrateur}" class="a-lien-admin"><i class="bi bi-shield-lock"></i>${T.accesAdmin}</a>
                <button type="button" class="a-rond a-haut" data-section="accueil" aria-label="${T.pied.haut}"><i class="bi bi-arrow-up"></i></button>
            </div>
        </div>
    </footer>

    <div class="a-assistant">
        <div class="a-chat" role="dialog" aria-modal="false" aria-label="${T.assistant.titre}" aria-hidden="true">
            <div class="a-chat-tete">
                <span class="a-avatar">${ROBOT()}</span>
                <div><strong>${T.assistant.titre}</strong><small>${T.assistant.statut}</small></div>
                <button type="button" class="a-rond" data-assistant-fermer aria-label="${T.assistant.fermer}"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="a-chat-fil" aria-live="polite"></div>
            <div class="a-suggestions">${T.assistant.suggestions.map((s) => html`<button type="button" data-suggestion>${s}</button>`)}</div>
            <form class="a-chat-form" autocomplete="off">
                <input type="text" name="question" maxlength="200" placeholder="${T.assistant.placeholder}" aria-label="${T.assistant.placeholder}">
                <button type="submit" aria-label="${T.assistant.envoyer}"><i class="bi bi-send"></i></button>
            </form>
        </div>
        <button type="button" class="a-lanceur" data-assistant-basculer aria-label="${T.assistant.ouvrir}">
            <span class="a-bulle-aide">${T.assistant.bulle}</span>
            <span class="a-avatar">${ROBOT()}</span>
        </button>
    </div>
</div>`;
}

/* ------------------------------------------------------------------ Comportements */

const mouvementReduit = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function allerA(id) {
    const comportement = mouvementReduit() ? 'auto' : 'smooth';
    if (id === 'accueil') {
        window.scrollTo({ top: 0, behavior: comportement });
        return;
    }
    document.getElementById(id)?.scrollIntoView({ behavior: comportement, block: 'start' });
}

/** Carrousel 3D : rotation continue, pause au survol, glisser, flèches, points et clavier. */
function brancherCarrousel(racine, signal, estActif) {
    const scene = $('.a-scene', racine);
    const anneau = $('.a-anneau', scene);
    const cartes = $$('.a-carte', anneau);
    const points = $$('[data-point]', scene);
    const N = cartes.length;
    const PAS = 360 / N;
    const reduit = mouvementReduit();
    const VITESSE = reduit ? 0 : -15; // degrés par seconde

    let angle = 0;
    let vitesse = VITESSE;
    let cible = null;
    let elan = 0;
    let survol = false;
    let glisse = false;
    let dernierX = 0;
    let dernierT = 0;
    let inclinaison = 0;
    let inclinaisonCible = 0;
    let faceAffichee = -1;
    let visible = true;
    let enCours = false;
    let precedent = 0;

    function image(maintenant) {
        if (!estActif() || !visible) {
            enCours = false;
            return;
        }
        const dt = Math.min((maintenant - precedent) / 1000, 0.25);
        precedent = maintenant;

        const vitesseVoulue = survol || glisse ? 0 : VITESSE;
        vitesse += (vitesseVoulue - vitesse) * Math.min(dt * 2.5, 1);
        if (cible !== null) {
            const ecart = cible - angle;
            angle += ecart * Math.min(dt * 7, 1);
            if (Math.abs(ecart) < 0.05) {
                angle = cible;
                cible = null;
            }
        } else if (!glisse) {
            angle += (vitesse + elan) * dt;
            elan *= Math.pow(0.03, dt);
            if (Math.abs(elan) < 0.5) elan = 0;
        }
        inclinaison += (inclinaisonCible - inclinaison) * Math.min(dt * 4, 1);
        anneau.style.transform = `rotateX(${(-9 + inclinaison).toFixed(2)}deg) rotateY(${angle.toFixed(2)}deg)`;

        let face = 0;
        let meilleur = -2;
        cartes.forEach((carte, i) => {
            const c = Math.cos(((angle + i * PAS) * Math.PI) / 180);
            const n = (c + 1) / 2;
            carte.style.opacity = (0.2 + 0.8 * n ** 1.5).toFixed(3);
            carte.style.filter = `brightness(${(0.55 + 0.45 * n).toFixed(3)})`;
            if (c > meilleur) {
                meilleur = c;
                face = i;
            }
        });
        if (face !== faceAffichee) {
            faceAffichee = face;
            points.forEach((p, i) => {
                p.classList.toggle('actif', i === face);
                p.setAttribute('aria-current', i === face ? 'true' : 'false');
            });
        }
        requestAnimationFrame(image);
    }

    function demarrer() {
        if (enCours || !estActif()) return;
        enCours = true;
        precedent = performance.now();
        requestAnimationFrame(image);
    }

    const allerVers = (i) => {
        const k = Math.round((angle + i * PAS) / 360);
        cible = 360 * k - i * PAS;
        elan = 0;
    };
    const decaler = (sens) => {
        cible = (Math.round(angle / PAS) - sens) * PAS;
        elan = 0;
    };

    scene.addEventListener('click', (e) => {
        if (e.target.closest('[data-precedent]')) decaler(-1);
        else if (e.target.closest('[data-suivant]')) decaler(1);
        else if (e.target.closest('[data-point]')) allerVers(Number(e.target.closest('[data-point]').dataset.point));
    }, { signal });
    scene.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') { decaler(-1); e.preventDefault(); }
        if (e.key === 'ArrowRight') { decaler(1); e.preventDefault(); }
    }, { signal });

    scene.addEventListener('pointerenter', () => { survol = true; }, { signal });
    scene.addEventListener('pointerleave', () => { survol = false; inclinaisonCible = 0; }, { signal });
    scene.addEventListener('pointerdown', (e) => {
        if (e.target.closest('button') || e.button !== 0) return;
        glisse = true;
        cible = null;
        elan = 0;
        dernierX = e.clientX;
        dernierT = performance.now();
        scene.setPointerCapture(e.pointerId);
        scene.classList.add('glisse');
    }, { signal });
    scene.addEventListener('pointermove', (e) => {
        if (e.pointerType === 'mouse' && !reduit) {
            const zone = scene.getBoundingClientRect();
            inclinaisonCible = ((e.clientY - zone.top) / zone.height - 0.5) * -8;
        }
        if (!glisse) return;
        const maintenant = performance.now();
        const dx = e.clientX - dernierX;
        const delta = dx * 0.32;
        angle += delta;
        elan = Math.max(-260, Math.min(260, delta / Math.max((maintenant - dernierT) / 1000, 0.008)));
        dernierX = e.clientX;
        dernierT = maintenant;
    }, { signal });
    const relacher = () => {
        if (!glisse) return;
        glisse = false;
        scene.classList.remove('glisse');
        if (performance.now() - dernierT > 120) elan = 0;
    };
    scene.addEventListener('pointerup', relacher, { signal });
    scene.addEventListener('pointercancel', relacher, { signal });

    // Économie : l'animation s'arrête quand le carrousel n'est plus à l'écran.
    const observateur = new IntersectionObserver(([entree]) => {
        visible = entree.isIntersecting;
        if (visible) demarrer();
    });
    observateur.observe(scene);
    demarrer();
    return observateur;
}

function animerCompteur(el) {
    const fin = Number(el.dataset.compteur);
    const suffixe = el.dataset.suffixe || '';
    if (mouvementReduit()) {
        el.textContent = `${fin}${suffixe}`;
        return;
    }
    const debut = performance.now();
    const duree = 1400;
    const etape = (t) => {
        const p = Math.min((t - debut) / duree, 1);
        el.textContent = `${Math.round(fin * (1 - (1 - p) ** 3))}${suffixe}`;
        if (p < 1 && el.isConnected) requestAnimationFrame(etape);
    };
    requestAnimationFrame(etape);
}

/** Légère inclinaison 3D des cartes de service qui suit la souris. */
function brancherInclinaison(racine, signal) {
    if (mouvementReduit() || !window.matchMedia('(hover: hover)').matches) return;
    $$('.a-service', racine).forEach((carte) => {
        carte.addEventListener('pointermove', (e) => {
            const zone = carte.getBoundingClientRect();
            const x = (e.clientX - zone.left) / zone.width;
            const y = (e.clientY - zone.top) / zone.height;
            carte.style.setProperty('--ry', `${((x - 0.5) * 10).toFixed(2)}deg`);
            carte.style.setProperty('--rx', `${((0.5 - y) * 10).toFixed(2)}deg`);
            carte.style.setProperty('--mx', `${(x * 100).toFixed(1)}%`);
            carte.style.setProperty('--my', `${(y * 100).toFixed(1)}%`);
        }, { signal });
        carte.addEventListener('pointerleave', () => {
            carte.style.setProperty('--rx', '0deg');
            carte.style.setProperty('--ry', '0deg');
        }, { signal });
    });
}

/** Retire les accents et met en minuscules, pour comparer les mots-clés. */
const normaliser = (texte) => texte.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

function repondre(question, T) {
    const q = normaliser(question);
    let meilleure = null;
    let score = 0;
    T.assistant.reponses.forEach(([mots, texte]) => {
        const s = mots.filter((mot) => q.includes(mot)).length;
        if (s > score) {
            score = s;
            meilleure = texte;
        }
    });
    return meilleure || T.assistant.inconnu;
}

/** Assistant d'aide : réponses instantanées à partir de la base de questions fréquentes. */
function brancherAssistant(racine, T, signal) {
    const widget = $('.a-assistant', racine);
    const panneau = $('.a-chat', widget);
    const fil = $('.a-chat-fil', widget);
    const formulaire = $('.a-chat-form', widget);
    const champ = formulaire.elements.question;
    const lanceur = $('[data-assistant-basculer]', widget);

    const ajouter = (auteur, texte, enCours = false) => {
        const bulle = document.createElement('div');
        bulle.className = `a-bulle a-bulle-${auteur}${enCours ? ' ecrit' : ''}`;
        if (enCours) {
            bulle.append(document.createElement('span'), document.createElement('span'), document.createElement('span'));
        } else {
            bulle.textContent = texte;
        }
        fil.appendChild(bulle);
        fil.scrollTop = fil.scrollHeight;
        return bulle;
    };
    const ouvrir = () => {
        widget.classList.add('ouvert');
        panneau.setAttribute('aria-hidden', 'false');
        lanceur.setAttribute('aria-expanded', 'true');
        if (!fil.childElementCount) ajouter('bot', T.assistant.bienvenue);
        setTimeout(() => champ.focus({ preventScroll: true }), 250);
    };
    const fermer = () => {
        widget.classList.remove('ouvert');
        panneau.setAttribute('aria-hidden', 'true');
        lanceur.setAttribute('aria-expanded', 'false');
    };
    const poser = (question) => {
        const texte = question.trim();
        if (!texte) return;
        ajouter('moi', texte);
        champ.value = '';
        const attente = ajouter('bot', '', true);
        setTimeout(() => {
            attente.classList.remove('ecrit');
            attente.textContent = repondre(texte, T);
            fil.scrollTop = fil.scrollHeight;
        }, 600 + Math.min(texte.length * 8, 500));
    };

    racine.addEventListener('click', (e) => {
        if (e.target.closest('[data-assistant-ouvrir]')) ouvrir();
        else if (e.target.closest('[data-assistant-fermer]')) fermer();
        else if (e.target.closest('[data-assistant-basculer]')) (widget.classList.contains('ouvert') ? fermer : ouvrir)();
        else if (e.target.closest('[data-suggestion]')) poser(e.target.closest('[data-suggestion]').textContent);
    }, { signal });
    formulaire.addEventListener('submit', (e) => {
        e.preventDefault();
        poser(champ.value);
    }, { signal });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && widget.classList.contains('ouvert')) fermer();
    }, { signal });
}

/* ------------------------------------------------------------------ Page */

export function pageAccueil({ garderDefilement = false } = {}) {
    arreterPagePrecedente?.();
    const T = TEXTES[langue];
    document.title = `${T.titrePage} · ${NOM_APPLICATION}`;
    document.documentElement.lang = langue;

    const defilement = window.scrollY;
    $('#app').innerHTML = String(gabarit(T, session.estConnecte()));
    window.scrollTo(0, garderDefilement ? defilement : 0);

    const racine = $('.a-page');
    const controleur = new AbortController();
    const { signal } = controleur;
    const observateurs = [];
    let actif = true;
    const estActif = () => {
        if (actif && !racine.isConnected) arreter();
        return actif;
    };
    function arreter() {
        if (!actif) return;
        actif = false;
        controleur.abort();
        observateurs.forEach((o) => o.disconnect());
        document.documentElement.lang = 'fr';
    }
    arreterPagePrecedente = arreter;

    // En-tête : fond opaque après défilement, section active, menu mobile.
    const entete = $('.a-entete', racine);
    const majEntete = () => {
        if (!estActif()) return;
        entete.classList.toggle('defile', window.scrollY > 24);
    };
    window.addEventListener('scroll', majEntete, { passive: true, signal });
    majEntete();

    const boutonMenu = $('[data-menu]', racine);
    const menuConnexion = $('.a-connexion', racine);
    const fermerConnexion = () => {
        if (!menuConnexion) return;
        menuConnexion.classList.remove('ouvert');
        $('[data-connexion-menu]', menuConnexion).setAttribute('aria-expanded', 'false');
    };
    const fermerMenu = () => {
        racine.classList.remove('menu-ouvert');
        boutonMenu.setAttribute('aria-expanded', 'false');
    };
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') fermerConnexion();
    }, { signal });
    racine.addEventListener('click', (e) => {
        const boutonConnexion = e.target.closest('[data-connexion-menu]');
        if (boutonConnexion) {
            const ouvert = menuConnexion.classList.toggle('ouvert');
            boutonConnexion.setAttribute('aria-expanded', String(ouvert));
            fermerMenu();
            return;
        }
        if (!e.target.closest('.a-connexion-menu')) fermerConnexion();
        const lien = e.target.closest('[data-section]');
        if (lien) {
            allerA(lien.dataset.section);
            fermerMenu();
            return;
        }
        if (e.target.closest('[data-menu]')) {
            const ouvert = racine.classList.toggle('menu-ouvert');
            boutonMenu.setAttribute('aria-expanded', String(ouvert));
        } else if (!e.target.closest('.a-nav')) {
            fermerMenu();
        }
    }, { signal });

    $('[data-langue]', racine).addEventListener('change', (e) => {
        langue = e.target.value === 'en' ? 'en' : 'fr';
        localStorage.setItem('tp-langue', langue);
        pageAccueil({ garderDefilement: true });
    }, { signal });

    const liensNav = $$('[data-nav]', racine);
    const observateurSections = new IntersectionObserver((entrees) => {
        entrees.filter((e) => e.isIntersecting).forEach((e) => {
            const id = e.target.dataset.sectionId;
            liensNav.forEach((l) => {
                l.classList.toggle('actif', l.dataset.nav === id);
                if (l.dataset.nav === id) l.setAttribute('aria-current', 'true');
                else l.removeAttribute('aria-current');
            });
        });
    }, { rootMargin: '-45% 0px -50% 0px' });
    $$('[data-section-id]', racine).forEach((s) => observateurSections.observe(s));
    observateurs.push(observateurSections);

    // Apparition progressive des blocs et compteurs animés.
    const observateurRevele = new IntersectionObserver((entrees, obs) => {
        entrees.filter((e) => e.isIntersecting).forEach((e) => {
            e.target.classList.add('visible');
            $$('[data-compteur]', e.target).forEach(animerCompteur);
            obs.unobserve(e.target);
        });
    }, { threshold: 0.15 });
    $$('.a-revele', racine).forEach((el) => observateurRevele.observe(el));
    observateurs.push(observateurRevele);

    observateurs.push(brancherCarrousel(racine, signal, estActif));
    brancherInclinaison(racine, signal);
    brancherAssistant(racine, T, signal);
}

/** À appeler quand on quitte la page d'accueil (navigation interne). */
export function quitterAccueil() {
    if (!arreterPagePrecedente) return;
    arreterPagePrecedente();
    arreterPagePrecedente = null;
    window.scrollTo(0, 0);
}

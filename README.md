# TechnoPlus — Application web de gestion de stock

Application web de gestion de stock pour **TechnoPlus**, une entreprise de vente de matériel informatique basée à Casablanca.
Réalisée par le **Groupe 5** (Ingénieur informatique et réseaux, 2026/2027) à partir du cahier des charges du projet.

| Élément | Choix |
|---|---|
| Architecture | **Frontend et backend séparés** : `frontend/` (interface) appelle `backend/` (API JSON) |
| Backend | PHP 8.2 — framework **Symfony 7.4**, API REST JSON sous `/api` |
| Base de données | MySQL / MariaDB (XAMPP), ORM Doctrine |
| Frontend | HTML5, CSS3, **Bootstrap 5.3**, Bootstrap Icons, JavaScript (modules ES, sans outil de build), Chart.js |
| Export | Excel `.xlsx` (PhpSpreadsheet) |
| Tests | PHPUnit (33 tests : API reprenant la section 12 du cahier et e-mails) |

---

## 1. Installation (XAMPP)

### Prérequis
- XAMPP avec **PHP ≥ 8.2** et MySQL/MariaDB démarrés (panneau de contrôle XAMPP).
- Les dépendances sont déjà présentes dans `backend/vendor/`. Si besoin : `composer install` dans `backend/`.
- Une connexion internet pour charger Bootstrap, les icônes et Chart.js depuis le CDN jsDelivr.

### Étapes

1. **Configurer la connexion** : le fichier `backend/.env.local` contient l'adresse de la base :
   ```
   DATABASE_URL="mysql://root:@127.0.0.1:3306/technoplus_stock?serverVersion=10.4.32-MariaDB&charset=utf8mb4"
   ```
2. **Créer la base et les données de démonstration**. Deux méthodes au choix :
   - **En ligne de commande** (recommandé), depuis `backend/` :
     ```powershell
     php bin/console doctrine:database:create --if-not-exists
     ```
     ```powershell
     php bin/console doctrine:migrations:migrate --no-interaction
     ```
     ```powershell
     php bin/console app:donnees-demo --purger
     ```
   - **Avec phpMyAdmin** : importer `backend/database/01_creation_base.sql` puis `backend/database/02_donnees_demo.sql`.
3. **Lancer l'application**. Le projet comporte deux parties qui tournent ensemble :
   l'**API** (backend, port 8000) et l'**interface** (frontend, port 8080). Trois méthodes au choix :
   - **Le plus simple** : double-cliquer sur `demarrer.bat` à la racine du projet.
     Il démarre l'API dans une fenêtre à part, puis l'interface, et ouvre le navigateur sur <http://127.0.0.1:8080>.
   - **À la main**, dans deux terminaux ouverts à la racine `MonProjet` :
     ```powershell
     php -S 127.0.0.1:8000 -t backend/public backend/router.php
     ```
     ```powershell
     php -S 127.0.0.1:8080 -t frontend
     ```
     puis ouvrir <http://127.0.0.1:8080>.
   - **Apache de XAMPP** : ouvrir <http://localhost/MonProjet/frontend/>. L'interface appelle alors
     l'API sur <http://localhost/MonProjet/backend/public/api> (même origine ; `mod_rewrite` doit être actif).

> Utilisez la même forme d'adresse pour les deux parties (`127.0.0.1` **ou** `localhost`, sans les mélanger) :
> le cookie de session de l'API en dépend. L'adresse de l'API est calculée dans `frontend/js/config.js`.

> La base `technoplus` de l'ancienne version n'est pas modifiée : la nouvelle application utilise la base **`technoplus_stock`**.
> L'ancien script `backend/technoplus.sql` correspond à l'ancien schéma et n'est plus utilisé.

### E-mails entre l'administrateur et le fournisseur

Deux boîtes Gmail échangent des e-mails réels, chacune envoyant depuis son propre compte :

| Quand | De | À | Contenu |
|---|---|---|---|
| Un paiement est enregistré sur une commande (fiche commande → « Enregistrer le paiement ») | `fournisseurtechno@gmail.com` | `technoplusadmin@gmail.com` | Accusé de réception du paiement : montant, facture, reste à payer |
| L'administrateur clique sur **« Relancer le fournisseur »** dans une commande dont la date de livraison est dépassée | `technoplusadmin@gmail.com` | `fournisseurtechno@gmail.com` | Demande de l'état de la commande et d'une nouvelle date (le fournisseur peut répondre directement) |

Les e-mails partent immédiatement ; en cas de problème Gmail, le message d'erreur s'affiche dans l'application.
Un paiement n'est jamais bloqué par un e-mail. Les données de démonstration contiennent une commande en retard
(**CMD-2026-0003**) pour essayer la relance ; leur chargement n'envoie aucun e-mail.

**Configuration (une fois par PC) :**

1. Pour **chacun** des deux comptes Google : activer la **validation en deux étapes**, puis créer un
   **mot de passe d'application** sur <https://myaccount.google.com/apppasswords>. Gmail refuse le mot de passe
   habituel du compte : il faut ce code de 16 lettres (à saisir sans les espaces).
2. Dans `backend/.env.local` (fichier personnel, jamais envoyé sur GitHub), mettre les deux lignes :
   ```dotenv
   MAILER_DSN=smtp://technoplusadmin%40gmail.com:CODE_ADMIN@smtp.gmail.com:587
   MAILER_DSN_FOURNISSEUR=smtp://fournisseurtechno%40gmail.com:CODE_FOURNISSEUR@smtp.gmail.com:587
   ```
3. Vérifier avec la commande suivante (dans `backend/`), qui envoie un e-mail de test depuis chaque boîte :
   ```powershell
   php bin/console app:email:tester
   ```
4. *Facultatif* : relance automatique, une seule fois par commande en retard. Créer une tâche quotidienne dans le
   Planificateur de tâches Windows qui exécute `backend/bin/relancer-commandes.bat`.

### Comptes de démonstration

| Rôle | E-mail | Mot de passe | Page de connexion |
|---|---|---|---|
| Administrateur | `admin@technoplus.ma` | `Admin@2026` | `#/admin` (lien « Accès administrateur » en bas de l'accueil) |
| Gestionnaire de stock | `gestionnaire@technoplus.ma` | `Gestion@2026` | `#/connexion/gestionnaire` |
| Gestionnaire de stock | `stock@technoplus.ma` | `Gestion@2026` | `#/connexion/gestionnaire` |
| Fournisseur (Maroc Informatique SARL) | `fournisseur@marocinfo.ma` | `Fournisseur@2026` | `#/connexion/fournisseur` |
| Fournisseur (Atlas Distribution IT) | `fournisseur@atlas-it.ma` | `Fournisseur@2026` | `#/connexion/fournisseur` |
| Fournisseur (Sud Bureautique) | `fournisseur@sudbureautique.ma` | `Fournisseur@2026` | `#/connexion/fournisseur` |
| Fournisseur (Global Tech Import) | `fournisseur@globaltech.ma` | `Fournisseur@2026` | `#/connexion/fournisseur` |
| Fournisseur (Nord Accessoires, fournisseur désactivé) | `fournisseur@nordaccessoires.ma` | `Fournisseur@2026` | `#/connexion/fournisseur` |

Chaque fournisseur a son propre compte : une commande passée par l'administrateur ou un gestionnaire
n'apparaît que chez le fournisseur concerné (notification en direct dans son espace).
Sur une base déjà remplie, `php bin/console app:comptes-fournisseurs` ajoute les comptes fournisseur
manquants sans effacer les données.

Le bouton **Connexion** de la page d'accueil propose l'espace gestionnaire et l'espace fournisseur ;
l'administrateur dispose d'un accès séparé. L'API n'accepte un compte que dans son propre espace
(un administrateur est refusé sur la page gestionnaire, et inversement).

Ces comptes sont destinés à la démonstration : changez les mots de passe (menu *Mon profil*) avant toute utilisation réelle.

---

## 2. Fonctionnalités (périmètre du cahier des charges)

| Module (cahier §2) | Réalisation |
|---|---|
| **Authentification** | Connexion par e-mail / mot de passe, déconnexion, redirection selon le rôle, blocage après 5 échecs (15 min), expiration de session après 30 min d'inactivité. |
| **Produits** | CRUD complet, recherche (nom, référence, description), filtre par catégorie et par état (actif, stock faible, rupture, désactivé), tri des colonnes, pagination, fiche détaillée avec historique. |
| **Catégories** | CRUD complet ; suppression refusée si la catégorie contient des produits. |
| **Fournisseurs** | CRUD complet ; un fournisseur utilisé est désactivé (et non supprimé) pour préserver l'historique. |
| **Entrées de stock** | Produit, quantité, fournisseur, date, motif ; le stock augmente ; mouvement historisé. |
| **Sorties de stock** | Produit, quantité, motif (vente, utilisation interne…) ; vérification du stock ; aperçu en direct du stock après sortie. |
| **Alertes** | Liste automatique des produits dont le stock ≤ seuil, compteur dans le menu, notification interne au franchissement du seuil. |
| **Historique** | Filtres par produit, type, utilisateur et période ; stock avant → après pour chaque mouvement. |
| **Tableau de bord** | Nombre de produits, catégories, fournisseurs, stocks faibles ; valeur du stock ; graphiques ; derniers mouvements ; liens rapides. |
| **Utilisateurs** (admin) | Création, modification, activation / désactivation, rôles ; protection du dernier administrateur. |
| **Export Excel** (§5.1) | État du stock, historique des mouvements, entrées, sorties, alertes ; choix de la période ; fichier `.xlsx` mis en forme ; historique des exports. |
| **Espace fournisseur** (§3) | Commandes reçues, confirmation, préparation, expédition avec date prévue, refus, factures, paiements, profil. |
| **Commandes fournisseurs** | Création avec lignes dynamiques, suivi des étapes, réception (entrées de stock automatiques + facture TVA 20 %), paiements partiels ou complets. |
| **Notifications** | Cloche dans la barre supérieure : alertes de stock, événements de commande, paiements. |

### Règles de gestion

| Règle | Où elle est garantie |
|---|---|
| RG01 Référence unique | Index `UNIQUE` en base + contrainte `UniqueEntity` (`Entity/Produit.php`) |
| RG02 / RG03 Produit ↔ catégorie | Clé étrangère `id_categorie NOT NULL` (`ManyToOne`) |
| RG04 Seuil ≥ 0 | Contrainte `PositiveOrZero` + colonne `UNSIGNED` |
| RG05 / RG06 Entrée augmente, sortie diminue | `Service/StockService.php` |
| RG07 / RG08 Stock jamais négatif, sortie ≤ stock | `StockService::enregistrerSortie()` avec verrou `SELECT … FOR UPDATE` + `Produit::diminuerStock()` + colonne `UNSIGNED` |
| RG09 Alerte si stock ≤ seuil | `Produit::isEnAlerte()`, `ProduitRepository::findEnAlerte()` |
| RG10 / RG11 Mouvement historisé avec l'utilisateur | Table `mouvement` (`id_utilisateur NOT NULL`) |
| RG12 Quantités entières > 0 | `Dto/MouvementStockDto.php` + contrôle dans le service |
| RG13 Produit lié à un mouvement non supprimé | `ProduitController::supprimer()` → désactivation |
| RG14 Catégorie utilisée non supprimable | `CategorieController::supprimer()` + clé étrangère `RESTRICT` |
| RG15 Accès selon le rôle | `config/packages/security.yaml` (`access_control`) + `#[IsGranted]` sur les contrôleurs métier |

---

## 3. Sécurité (cahier §10)

- **Mots de passe** hachés avec bcrypt (`password_hash` / `password_verify` via le composant PasswordHasher) ; jamais stockés en clair.
- **Requêtes préparées** : tout l'accès aux données passe par Doctrine (requêtes paramétrées) → protection contre l'injection SQL.
- **Validation côté serveur** de toutes les données reçues par l'API (contraintes Symfony Validator) ; les contrôles du navigateur ne sont qu'un confort.
- **Protection CSRF** : toute requête qui modifie des données doit porter l'en-tête `X-Requested-With` (impossible à ajouter depuis un autre site sans autorisation CORS) et venir d'une origine autorisée.
- **CORS** limité aux origines listées dans `CORS_ORIGINES` (`backend/.env`), avec cookies autorisés uniquement pour elles.
- **Protection XSS** : le frontend échappe chaque valeur avant de l'afficher (gabarit `html` de `js/outils.js`) ; politique CSP dans `index.html`.
- **Sessions** : cookie `HttpOnly` / `SameSite=Lax`, identifiant régénéré à la connexion, expiration après 30 min d'inactivité, destruction à la déconnexion.
- **Contrôle des rôles** à chaque page et chaque action ; un fournisseur ne voit que ses propres commandes.
- **Transactions MySQL** (COMMIT / ROLLBACK) pour chaque mouvement et pour la réception d'une commande.
- **Compte MySQL dédié** : `backend/database/03_compte_mysql_application.sql` (droits `SELECT, INSERT, UPDATE, DELETE` uniquement).
- **Sauvegarde / restauration** : `backend/database/sauvegarder.bat` et `backend/database/restaurer.bat`.
- **Confirmation** demandée avant chaque suppression ou action sensible.
- Le dossier `backend/` est protégé par `.htaccess` : seul `public/` est exposé par Apache.
- Les erreurs de l'API sont renvoyées en JSON sans détail technique (code 401, 403, 404, 409, 422 ou 500).

---

## 4. Tests

Les tests reprennent les cas de la **section 12** et les tests de sécurité de la **section 10.1.4** du cahier des charges
(connexion valide / invalide, injection SQL, accès par rôle, référence en double, suppression de catégorie liée,
entrée 12 + 8 = 20, sortie 20 − 3 = 17, sortie de 25 refusée, alerte au seuil, historique, export Excel, cycle de commande…),
ainsi que la protection CSRF et CORS de l'API. Ils appellent l'API comme le fait le frontend.

Ils utilisent une base séparée `technoplus_stock_test`, recréée automatiquement. Depuis `backend/` :

```powershell
php bin/phpunit --testdox
```

---

## 5. Architecture

```
MonProjet/
├── demarrer.bat            Lance l'API (port 8000) et l'interface (port 8080)
├── frontend/               Interface : fichiers statiques, aucune dépendance à installer
│   ├── index.html          Page unique (Bootstrap, Chart.js, fenêtre de confirmation)
│   ├── css/app.css         Thème de l'application
│   └── js/
│       ├── config.js       Adresse de l'API
│       ├── api.js          Appels à l'API (fetch, cookie de session, erreurs)
│       ├── routeur.js      Navigation par ancre (#/produits/12)
│       ├── session.js      Utilisateur connecté, rôles, référentiels
│       ├── layout.js       Menu latéral selon le rôle, barre supérieure, notifications
│       ├── ui.js           Composants (badges, formulaires, pagination, messages)
│       ├── outils.js       Gabarit HTML sécurisé, formats (DH, dates)
│       ├── app.js          Point d'entrée : déclaration des pages et contrôle d'accès
│       └── pages/          Une page par module (produits, mouvements, commandes, espace fournisseur…)
└── backend/                API JSON Symfony
    ├── config/             Configuration (sécurité, base de données, CORS…)
    ├── database/           Scripts SQL (création, données de démo, compte MySQL) + sauvegarde/restauration
    ├── migrations/         Migration Doctrine du schéma
    ├── public/             Point d'entrée web (index.php, .htaccess)
    ├── src/
    │   ├── Api/            Normaliseur : conversion des entités en JSON
    │   ├── Command/        app:donnees-demo (jeu de données de démonstration)
    │   ├── Controller/Api/ Un contrôleur par module (Produit, Categorie, Mouvement, Commande…)
    │   ├── Dto/            Données des entrées / sorties de stock
    │   ├── Entity/         Modèle de données (12 entités = 12 tables)
    │   ├── EventSubscriber/ CORS et protection CSRF de l'API, erreurs JSON, expiration de session
    │   ├── Form/           Validation des données reçues
    │   ├── Repository/     Requêtes (recherche, filtres, statistiques)
    │   ├── Security/       Connexion JSON, réponses 401 / 403, vérification du statut du compte
    │   └── Service/        Règles métier : StockService, CommandeService, RapportExcelService…
    └── tests/              Tests fonctionnels PHPUnit de l'API
```

### Principaux points d'accès de l'API

Toutes les réponses sont en JSON. Les requêtes `POST`, `PUT` et `DELETE` envoient du JSON et l'en-tête `X-Requested-With: XMLHttpRequest`.

| Méthode et chemin | Rôle requis | Usage |
|---|---|---|
| `POST /api/connexion` · `POST /api/deconnexion` · `GET /api/moi` | — | Session (corps : `email`, `mot_de_passe`, `espace` = `gestionnaire`, `fournisseur` ou `administrateur`) |
| `GET /api/tableau-de-bord` · `GET /api/alertes` · `GET /api/referentiels` | gestionnaire | Indicateurs, alertes, listes de choix |
| `GET/POST /api/produits` · `GET/PUT/DELETE /api/produits/{id}` · `POST …/{id}/statut` | gestionnaire | Produits |
| `GET/POST /api/categories` · `GET/PUT/DELETE /api/categories/{id}` | gestionnaire | Catégories |
| `GET/POST /api/fournisseurs` · `GET/PUT/DELETE /api/fournisseurs/{id}` · `POST …/{id}/statut` | gestionnaire | Fournisseurs |
| `GET /api/mouvements` · `POST /api/mouvements/entree` · `POST /api/mouvements/sortie` | gestionnaire | Historique, entrées, sorties |
| `GET/POST /api/commandes` · `GET /api/commandes/{id}` · `POST …/{id}/annuler`, `…/receptionner`, `…/paiements` | gestionnaire | Commandes fournisseurs |
| `GET /api/rapports` · `POST /api/rapports/export` | gestionnaire | Export Excel (réponse : fichier `.xlsx`) |
| `GET/POST /api/utilisateurs` · `GET/PUT/DELETE /api/utilisateurs/{id}` · `POST …/{id}/statut` | administrateur | Comptes |
| `GET /api/profil` · `POST /api/profil/mot-de-passe` · `GET /api/notifications` · `POST …/{id}/lue`, `…/tout-lire` | connecté | Profil et notifications |
| `GET /api/espace-fournisseur` · `…/commandes`, `…/commandes/{id}` · `POST …/confirmer`, `…/preparer`, `…/refuser`, `…/expedier` · `…/factures`, `…/paiements`, `GET/PUT …/profil` | fournisseur | Espace fournisseur |

Liste complète : `php bin/console debug:router` depuis `backend/`.

### Modèle logique de données (MLD)

- **utilisateur** (<u>id_utilisateur</u>, nom, email, mot_de_passe, role, statut, #id_fournisseur, date_creation, derniere_connexion)
- **categorie** (<u>id_categorie</u>, nom, description)
- **fournisseur** (<u>id_fournisseur</u>, nom_entreprise, nom_contact, telephone, email, adresse, statut, date_creation)
- **produit** (<u>id_produit</u>, reference, nom, description, prix_achat, prix_vente, quantite, seuil_alerte, #id_categorie, #id_fournisseur, statut, date_creation, date_modification)
- **mouvement** (<u>id_mouvement</u>, #id_produit, #id_utilisateur, #id_fournisseur, #id_commande, type_mouvement, quantite, stock_avant, stock_apres, date_mouvement, motif, commentaire, date_enregistrement)
- **commande** (<u>id_commande</u>, reference, #id_fournisseur, #id_utilisateur, date_commande, montant_total, statut, commentaire)
- **ligne_commande** (<u>id_ligne</u>, #id_commande, #id_produit, quantite, prix_unitaire, sous_total)
- **livraison** (<u>id_livraison</u>, #id_commande, date_prevue, date_livraison, statut, commentaire)
- **facture** (<u>id_facture</u>, #id_commande, numero_facture, date_facture, montant_ht, tva, montant_ttc, statut)
- **paiement** (<u>id_paiement</u>, #id_fournisseur, #id_commande, montant, date_paiement, mode_paiement, statut, reference_operation)
- **notification** (<u>id_notification</u>, #id_utilisateur, titre, message, type, lien, date_creation, statut_lecture)
- **historique_export** (<u>id_export</u>, #id_utilisateur, nom_fichier, format, type_rapport, date_debut, date_fin, nombre_lignes, date_export)

---

## 6. Guide d'utilisation rapide

1. **Se connecter** avec un compte (voir le tableau plus haut). L'administrateur et le gestionnaire arrivent sur le *Tableau de bord*, le fournisseur sur son *Espace fournisseur*.
2. **Ajouter un produit** : *Produits → Ajouter un produit* (référence unique, catégorie, prix, quantité initiale, seuil d'alerte).
3. **Enregistrer une réception** : *Entrée de stock* → choisir le produit, la quantité et le fournisseur → *Valider l'entrée*.
4. **Enregistrer une vente** : *Sortie de stock* → l'aperçu indique le stock restant ; une quantité supérieure au stock est refusée.
5. **Surveiller le stock** : la page *Alertes* liste les produits à réapprovisionner, avec un bouton d'entrée rapide.
6. **Commander** : *Commandes → Nouvelle commande*. Le fournisseur confirme puis expédie depuis son espace ; à l'arrivée, *Réceptionner la livraison* met le stock à jour et génère la facture ; les paiements s'enregistrent sur la fiche de la commande.
7. **Exporter** : *Export Excel* → type de rapport, période → *Exporter Excel*.
8. **Administrer** (administrateur) : *Utilisateurs* pour créer les comptes et attribuer les rôles.

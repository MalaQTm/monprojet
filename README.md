# TechnoPlus — Application web de gestion de stock

Application web de gestion de stock pour **TechnoPlus**, une entreprise de vente de matériel informatique basée à Casablanca.
Réalisée par le **Groupe 5** (Ingénieur informatique et réseaux, 2026/2027) à partir du cahier des charges du projet.

| Élément | Choix |
|---|---|
| Langage serveur | PHP 8.2 — framework **Symfony 7.4** |
| Base de données | MySQL / MariaDB (XAMPP), ORM Doctrine |
| Interface | HTML5, CSS3, **Bootstrap 5.3**, Bootstrap Icons, JavaScript, Chart.js |
| Export | Excel `.xlsx` (PhpSpreadsheet) |
| Tests | PHPUnit (19 tests fonctionnels reprenant la section 12 du cahier) |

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
3. **Lancer l'application**. Deux méthodes au choix :
   - Serveur PHP intégré, depuis `backend/` :
     ```powershell
     php -S 127.0.0.1:8000 -t public router.php
     ```
     puis ouvrir <http://127.0.0.1:8000>.
   - **Apache de XAMPP** : ouvrir <http://localhost/MonProjet/backend/public/>
     (le fichier `public/.htaccess` gère la réécriture d'URL, `mod_rewrite` doit être actif).

> La base `technoplus` de l'ancienne version n'est pas modifiée : la nouvelle application utilise la base **`technoplus_stock`**.
> L'ancien script `backend/technoplus.sql` correspond à l'ancien schéma et n'est plus utilisé.

### Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@technoplus.ma` | `Admin@2026` |
| Gestionnaire de stock | `gestionnaire@technoplus.ma` | `Gestion@2026` |
| Gestionnaire de stock | `stock@technoplus.ma` | `Gestion@2026` |
| Fournisseur (Maroc Informatique SARL) | `fournisseur@marocinfo.ma` | `Fournisseur@2026` |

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
- **Validation côté serveur** de tous les formulaires (contraintes Symfony Validator) ; le JavaScript n'est qu'un complément.
- **Protection CSRF** sur tous les formulaires et toutes les actions (suppression, changement de statut…).
- **Sessions** : cookie `HttpOnly` / `SameSite=Lax`, identifiant régénéré à la connexion, expiration après 30 min d'inactivité, destruction à la déconnexion.
- **Contrôle des rôles** à chaque page et chaque action ; un fournisseur ne voit que ses propres commandes.
- **Transactions MySQL** (COMMIT / ROLLBACK) pour chaque mouvement et pour la réception d'une commande.
- **Compte MySQL dédié** : `backend/database/03_compte_mysql_application.sql` (droits `SELECT, INSERT, UPDATE, DELETE` uniquement).
- **Sauvegarde / restauration** : `backend/database/sauvegarder.bat` et `backend/database/restaurer.bat`.
- **Confirmation** demandée avant chaque suppression ou action sensible.
- Le dossier `backend/` est protégé par `.htaccess` : seul `public/` est exposé par Apache.

---

## 4. Tests

Les tests reprennent les cas de la **section 12** et les tests de sécurité de la **section 10.1.4** du cahier des charges
(connexion valide / invalide, injection SQL, accès par rôle, référence en double, suppression de catégorie liée,
entrée 12 + 8 = 20, sortie 20 − 3 = 17, sortie de 25 refusée, alerte au seuil, historique, export Excel, cycle de commande…).

Ils utilisent une base séparée `technoplus_stock_test`, recréée automatiquement. Depuis `backend/` :

```powershell
php bin/phpunit --testdox
```

---

## 5. Architecture

```
backend/
├── assets/                 CSS (styles/app.css) et JavaScript (app.js) de l'interface
├── config/                 Configuration Symfony (sécurité, base de données, Twig…)
├── database/               Scripts SQL (création, données de démo, compte MySQL) + sauvegarde/restauration
├── migrations/             Migration Doctrine du schéma
├── public/                 Point d'entrée web (index.php, .htaccess)
├── src/
│   ├── Command/            app:donnees-demo (jeu de données de démonstration)
│   ├── Controller/         Un contrôleur par module (Produit, Categorie, Mouvement, Commande…)
│   ├── Dto/                Données des formulaires d'entrée / sortie
│   ├── Entity/             Modèle de données (12 entités = 12 tables)
│   ├── EventSubscriber/    Dernière connexion, expiration de session
│   ├── Form/               Formulaires Symfony
│   ├── Repository/         Requêtes (recherche, filtres, statistiques)
│   ├── Security/           Vérification du statut du compte, page « Accès refusé »
│   ├── Service/            Règles métier : StockService, CommandeService, RapportExcelService…
│   └── Twig/               Filtres d'affichage (montants en DH…)
├── templates/              Vues Twig (un dossier par module)
└── tests/                  Tests fonctionnels PHPUnit
```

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

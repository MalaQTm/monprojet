-- =====================================================
-- Base de données TechnoPlus (d'après le diagramme de classes)
-- Import complet dans une base neuve ou vide via phpMyAdmin.
-- Ne supprime pas la base existante. Sauvegarder avant tout nouvel import.
-- =====================================================

CREATE DATABASE IF NOT EXISTS technoplus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE technoplus;

-- -----------------------------------------------------
-- UTILISATEUR (classe mère) + sous-classes (héritage)
-- -----------------------------------------------------
CREATE TABLE utilisateur (
    id_utilisateur INT AUTO_INCREMENT PRIMARY KEY,
    nom            VARCHAR(100) NOT NULL,
    prenom         VARCHAR(100) NOT NULL,
    email          VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe   VARCHAR(255) NOT NULL,          -- hash (password_hash), jamais en clair
    role           ENUM('administrateur','gestionnaire','fournisseur') NOT NULL,
    statut         TINYINT(1) NOT NULL DEFAULT 1   -- 1 = actif, 0 = inactif
) ENGINE=InnoDB;

CREATE TABLE administrateur (
    id_admin INT PRIMARY KEY,
    FOREIGN KEY (id_admin) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE gestionnaire_stock (
    id_gestionnaire INT PRIMARY KEY,
    FOREIGN KEY (id_gestionnaire) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE fournisseur (
    id_fournisseur INT PRIMARY KEY,
    FOREIGN KEY (id_fournisseur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- CATEGORIE
-- -----------------------------------------------------
CREATE TABLE categorie (
    id_categorie INT AUTO_INCREMENT PRIMARY KEY,
    nom          VARCHAR(100) NOT NULL UNIQUE,
    description  TEXT
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- PRODUIT (appartient à une catégorie)
-- -----------------------------------------------------
CREATE TABLE produit (
    id_produit   INT AUTO_INCREMENT PRIMARY KEY,
    nom          VARCHAR(150) NOT NULL,
    description  TEXT,
    prix         DECIMAL(10,2) NOT NULL CHECK (prix >= 0),
    stock_actuel INT NOT NULL DEFAULT 0 CHECK (stock_actuel >= 0),
    stock_min    INT NOT NULL DEFAULT 0 CHECK (stock_min >= 0),
    image        VARCHAR(255),
    id_categorie INT NOT NULL,
    FOREIGN KEY (id_categorie) REFERENCES categorie(id_categorie)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- STOCK (un produit a un enregistrement de stock)
-- -----------------------------------------------------
CREATE TABLE stock (
    id_stock           INT AUTO_INCREMENT PRIMARY KEY,
    quantite           INT NOT NULL DEFAULT 0 CHECK (quantite >= 0),
    seuil_min          INT NOT NULL DEFAULT 0 CHECK (seuil_min >= 0),
    date_mise_a_jour   DATE NOT NULL DEFAULT (CURRENT_DATE),
    id_produit         INT NOT NULL UNIQUE,
    FOREIGN KEY (id_produit) REFERENCES produit(id_produit) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- COMMANDE
-- -----------------------------------------------------
CREATE TABLE commande (
    id_commande   INT AUTO_INCREMENT PRIMARY KEY,
    date_commande DATE NOT NULL DEFAULT (CURRENT_DATE),
    montant_total DECIMAL(10,2) NOT NULL DEFAULT 0,
    statut        ENUM('en_attente','validee','livree','annulee') NOT NULL DEFAULT 'en_attente',
    id_utilisateur INT NULL,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Association Produit 0..* <-> 0..* Commande
CREATE TABLE ligne_commande (
    id_commande   INT NOT NULL,
    id_produit    INT NOT NULL,
    quantite      INT NOT NULL CHECK (quantite > 0),
    prix_unitaire DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (id_commande, id_produit),
    FOREIGN KEY (id_commande) REFERENCES commande(id_commande) ON DELETE CASCADE,
    FOREIGN KEY (id_produit)  REFERENCES produit(id_produit)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- PAIEMENT (1 commande est réglée par 1 paiement)
-- -----------------------------------------------------
CREATE TABLE paiement (
    id_paiement   INT AUTO_INCREMENT PRIMARY KEY,
    montant       DECIMAL(10,2) NOT NULL,
    date_paiement DATE NOT NULL DEFAULT (CURRENT_DATE),
    methode       VARCHAR(50) NOT NULL,
    statut        VARCHAR(30) NOT NULL DEFAULT 'en_attente',
    id_commande   INT NOT NULL UNIQUE,
    FOREIGN KEY (id_commande) REFERENCES commande(id_commande) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- FACTURE (concerne 1 commande)
-- -----------------------------------------------------
CREATE TABLE facture (
    id_facture   INT AUTO_INCREMENT PRIMARY KEY,
    numero       VARCHAR(30) NOT NULL UNIQUE,
    date_facture DATE NOT NULL DEFAULT (CURRENT_DATE),
    montant_ht   DECIMAL(10,2) NOT NULL,
    tva          DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    montant_ttc  DECIMAL(10,2) NOT NULL,
    id_commande  INT NOT NULL UNIQUE,
    FOREIGN KEY (id_commande) REFERENCES commande(id_commande) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- LIVRAISON (une commande a 0..* livraisons)
-- -----------------------------------------------------
CREATE TABLE livraison (
    id_livraison   INT AUTO_INCREMENT PRIMARY KEY,
    date_livraison DATE,
    statut         VARCHAR(30) NOT NULL DEFAULT 'en_preparation',
    numero_suivi   VARCHAR(50),
    id_commande    INT NOT NULL,
    FOREIGN KEY (id_commande) REFERENCES commande(id_commande) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- HISTORIQUE_EXPORT (l'administrateur effectue 0..* exports)
-- -----------------------------------------------------
CREATE TABLE historique_export (
    id_export   INT AUTO_INCREMENT PRIMARY KEY,
    nom_fichier VARCHAR(255) NOT NULL,
    format      VARCHAR(10) NOT NULL DEFAULT 'xlsx',
    date_export DATE NOT NULL DEFAULT (CURRENT_DATE),
    id_admin    INT NOT NULL,
    FOREIGN KEY (id_admin) REFERENCES administrateur(id_admin)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- MOUVEMENT_STOCK : demandé par le cahier des charges
-- (entrées/sorties + historique, RG10 et RG11), absent du diagramme
-- -----------------------------------------------------
CREATE TABLE mouvement_stock (
    id_mouvement   INT AUTO_INCREMENT PRIMARY KEY,
    type_mouvement ENUM('entree','sortie') NOT NULL,
    quantite       INT NOT NULL CHECK (quantite > 0),
    date_mouvement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    motif          VARCHAR(255),
    id_produit     INT NOT NULL,
    id_utilisateur INT NOT NULL,
    FOREIGN KEY (id_produit)     REFERENCES produit(id_produit),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur)
) ENGINE=InnoDB;

-- =====================================================
-- DONNÉES FICTIVES DE DÉMONSTRATION (MAD)
-- =====================================================
-- Les comptes de test sont hachés avec bcrypt.
-- Commande.id_utilisateur désigne ici le compte fournisseur.
-- Commande.montant_total = somme HT des lignes ; paiement = TTC facture.
-- Les produits sans image ont image = NULL.
SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO utilisateur (id_utilisateur, nom, prenom, email, mot_de_passe, role, statut) VALUES
(1, 'TechnoPlus', 'Admin', 'admin@technoplus.ma', '$2y$12$76HN2gA.BoHOxY/fjaD4zOSCZhP1TzxgMHevO6FUHl2flqThZ52cq', 'administrateur', 1),
(2, 'Alaoui', 'Sara', 'stock@technoplus.ma', '$2y$12$ROopDh0q/ifXrzQ91jllYOugz2GLExUWI5qWY.kBOhr45TvGVHaZ.', 'gestionnaire', 1),
(3, 'TechnoPlus', 'Support', 'support@technoplus.ma', '$2y$12$cDHp/Orlv4VGb20KFoC0v.bdySnWYxhTDygwpIjcroXwM0qaOSOCi', 'administrateur', 1),
(4, 'Bennani', 'Yassine', 'yassine@technoplus.ma', '$2y$12$5QMsGxa5n3vLRY23vrFoSexFiTgxxU5uHJaE7oE17XLTsYL00ncj6', 'gestionnaire', 1),
(5, 'El Mansouri', 'Imane', 'imane@technoplus.ma', '$2y$12$zAX7u6qmpLxvGHGSR3VRO.S2Vcn.8V1RJOdeh5PpoUP0mIuH62Y7u', 'gestionnaire', 0),
(6, 'Atlas Informatique', 'Contact Atlas', 'atlas@example.test', '$2y$12$/i6w5c3ok3Wa9iIU0ZFM9OR9MqhB9d5IDkkGp9n2F/mkecZZ8zhSa', 'fournisseur', 1),
(7, 'Casa Digital Distribution', 'Contact Casa Digital', 'casa.digital@example.test', '$2y$12$.HdM9m0WGXPSgkENaTYIuu1bYBw1q2WeyGXU3KqmZqIAvfEViYBOS', 'fournisseur', 1),
(8, 'Maghreb Tech', 'Contact Maghreb', 'maghreb.tech@example.test', '$2y$12$iVdzJFvaTyJ8Pctht5AwBunigNwddN2Awy9wzR9DQML6RE0uM3.k6', 'fournisseur', 1),
(9, 'Nova Périphériques', 'Contact Nova', 'nova@example.test', '$2y$12$nALvKHXkmCzp8lKmtoyYuOXLxlr.xMZwNxjrvfhmkIb4tE5DL5mgC', 'fournisseur', 1),
(10, 'Maroc Print Solutions', 'Contact Maroc Print', 'print@example.test', '$2y$12$cnW7Wz6P0u.UjUsO4cPevuSB291w5L3c8zipnTO5UA5EQ5VeJ5x/i', 'fournisseur', 1),
(11, 'Nord Connect', 'Contact Nord', 'nord.connect@example.test', '$2y$12$0.1Kx1SyOpJaaHUO3C5/COczHn.w.eUPjTrRsqwwddOFxHry0x8CK', 'fournisseur', 0);

INSERT INTO administrateur (id_admin) VALUES
(1),
(3);

INSERT INTO gestionnaire_stock (id_gestionnaire) VALUES
(2),
(4),
(5);

INSERT INTO fournisseur (id_fournisseur) VALUES
(6),
(7),
(8),
(9),
(10),
(11);

INSERT INTO categorie (id_categorie, nom, description) VALUES
(1, 'Ordinateurs', 'Ordinateurs portables et fixes'),
(2, 'Périphériques', 'Claviers, souris et équipements de saisie'),
(3, 'Écrans', 'Moniteurs et écrans professionnels'),
(4, 'Imprimantes', 'Imprimantes et consommables'),
(5, 'Stockage', 'Disques SSD, disques durs et clés USB'),
(6, 'Réseau et accessoires', 'Routeurs, câbles, hubs et adaptateurs');

INSERT INTO produit (id_produit, nom, description, prix, stock_actuel, stock_min, id_categorie) VALUES
(1, 'Laptop HP 15', 'Portable 15 pouces, 8 Go RAM, SSD 512 Go', 5500.00, 12, 3, 1),
(2, 'Clavier Logitech K380', 'Clavier Bluetooth compact', 250.00, 30, 5, 2),
(3, 'Souris Dell MS116', 'Souris optique filaire USB', 90.00, 4, 5, 2),
(4, 'Écran Samsung 24 pouces', 'Écran Full HD 75 Hz', 1300.00, 8, 2, 3),
(5, 'Lenovo IdeaPad Slim 3', 'Portable Ryzen 5, 16 Go RAM, SSD 512 Go', 6400.00, 15, 5, 1),
(6, 'Dell Inspiron 15', 'Portable Intel Core i5, 16 Go RAM', 7200.00, 2, 4, 1),
(7, 'ASUS VivoBook 15', 'Écran 15,6 pouces, SSD 512 Go', 5950.00, 0, 3, 1),
(8, 'Acer Aspire 5', 'Portable Core i5, SSD 512 Go', 6300.00, 7, 4, 1),
(9, 'Logitech MX Master 3S', 'Souris ergonomique sans fil', 990.00, 9, 4, 2),
(10, 'Clavier Redragon K552', 'Clavier mécanique rétroéclairé', 450.00, 5, 5, 2),
(11, 'Casque HyperX Cloud Stinger', 'Casque audio avec microphone', 490.00, 18, 5, 2),
(12, 'Écran LG UltraGear 27 pouces', 'QHD, 144 Hz', 2900.00, 3, 6, 3),
(13, 'Écran Dell 24 pouces', 'IPS Full HD, usage professionnel', 1590.00, 14, 4, 3),
(14, 'Écran AOC 27 pouces', 'Full HD, 100 Hz', 1750.00, 0, 3, 3),
(15, 'HP LaserJet M110w', 'Imprimante laser monochrome Wi-Fi', 1550.00, 11, 3, 4),
(16, 'Canon PIXMA G3410', 'Imprimante multifonction à réservoir', 1850.00, 2, 5, 4),
(17, 'Toner HP 142A', 'Cartouche toner noir', 520.00, 20, 8, 4),
(18, 'SSD Samsung 870 EVO 1 To', 'Disque SSD SATA interne', 1050.00, 16, 5, 5),
(19, 'SSD Crucial P3 Plus 1 To', 'Disque SSD NVMe PCIe', 850.00, 6, 6, 5),
(20, 'SanDisk Ultra 128 Go', 'Clé USB 3.0', 115.00, 32, 12, 5),
(21, 'WD Elements 2 To', 'Disque dur externe USB', 890.00, 10, 4, 5),
(22, 'TP-Link Archer AX23', 'Routeur Wi-Fi 6', 680.00, 13, 5, 6),
(23, 'Hub USB-C 7-en-1', 'HDMI, USB-A, lecteur SD et USB-C', 320.00, 1, 6, 6),
(24, 'Câble HDMI 2.1 2 m', 'Câble vidéo 4K', 120.00, 45, 10, 6);

INSERT INTO stock (id_stock, quantite, seuil_min, date_mise_a_jour, id_produit) VALUES
(1, 12, 3, '2026-12-18', 1),
(2, 30, 5, '2026-12-18', 2),
(3, 4, 5, '2026-12-18', 3),
(4, 8, 2, '2026-12-18', 4),
(5, 15, 5, '2026-12-18', 5),
(6, 2, 4, '2026-12-18', 6),
(7, 0, 3, '2026-12-18', 7),
(8, 7, 4, '2026-12-18', 8),
(9, 9, 4, '2026-12-18', 9),
(10, 5, 5, '2026-12-18', 10),
(11, 18, 5, '2026-12-18', 11),
(12, 3, 6, '2026-12-18', 12),
(13, 14, 4, '2026-12-18', 13),
(14, 0, 3, '2026-12-18', 14),
(15, 11, 3, '2026-12-18', 15),
(16, 2, 5, '2026-12-18', 16),
(17, 20, 8, '2026-12-18', 17),
(18, 16, 5, '2026-12-18', 18),
(19, 6, 6, '2026-12-18', 19),
(20, 32, 12, '2026-12-18', 20),
(21, 10, 4, '2026-12-18', 21),
(22, 13, 5, '2026-12-18', 22),
(23, 1, 6, '2026-12-18', 23),
(24, 45, 10, '2026-12-18', 24);

INSERT INTO commande (id_commande, date_commande, montant_total, statut, id_utilisateur) VALUES
(1, '2026-07-06', 92800.00, 'livree', 6),
(2, '2026-07-21', 7900.00, 'livree', 9),
(3, '2026-08-10', 29700.00, 'livree', 7),
(4, '2026-08-25', 17400.00, 'livree', 10),
(5, '2026-09-08', 15025.00, 'livree', 8),
(6, '2026-09-22', 8520.00, 'annulee', 11),
(7, '2026-10-05', 111800.00, 'livree', 6),
(8, '2026-10-19', 19900.00, 'livree', 7),
(9, '2026-11-03', 12320.00, 'livree', 9),
(10, '2026-11-18', 15500.00, 'livree', 10),
(11, '2026-12-03', 15880.00, 'validee', 8),
(12, '2026-12-09', 42800.00, 'validee', 7),
(13, '2026-12-15', 65200.00, 'en_attente', 6),
(14, '2026-12-17', 6900.00, 'en_attente', 9);

INSERT INTO ligne_commande (id_commande, id_produit, quantite, prix_unitaire) VALUES
(1, 1, 10, 4800.00),
(1, 5, 8, 5600.00),
(2, 2, 20, 180.00),
(2, 3, 15, 60.00),
(2, 10, 10, 340.00),
(3, 4, 10, 1050.00),
(3, 12, 8, 2400.00),
(4, 15, 8, 1200.00),
(4, 17, 20, 390.00),
(5, 18, 15, 860.00),
(5, 20, 25, 85.00),
(6, 22, 12, 510.00),
(6, 23, 10, 240.00),
(7, 6, 8, 6100.00),
(7, 7, 6, 5100.00),
(7, 8, 6, 5400.00),
(8, 13, 10, 1290.00),
(8, 14, 5, 1400.00),
(9, 9, 10, 800.00),
(9, 11, 12, 360.00),
(10, 16, 8, 1450.00),
(10, 17, 10, 390.00),
(11, 19, 15, 680.00),
(11, 21, 8, 710.00),
(12, 12, 12, 2400.00),
(12, 14, 10, 1400.00),
(13, 7, 8, 5100.00),
(13, 6, 4, 6100.00),
(14, 3, 30, 60.00),
(14, 10, 15, 340.00);

INSERT INTO livraison (id_livraison, date_livraison, statut, numero_suivi, id_commande) VALUES
(1, '2026-07-11', 'livree', 'TP-LIV-2026-0001', 1),
(2, '2026-07-26', 'livree', 'TP-LIV-2026-0002', 2),
(3, '2026-08-15', 'livree', 'TP-LIV-2026-0003', 3),
(4, '2026-08-30', 'livree', 'TP-LIV-2026-0004', 4),
(5, '2026-09-13', 'livree', 'TP-LIV-2026-0005', 5),
(6, '2026-10-10', 'livree', 'TP-LIV-2026-0007', 7),
(7, '2026-10-24', 'livree', 'TP-LIV-2026-0008', 8),
(8, '2026-11-08', 'livree', 'TP-LIV-2026-0009', 9),
(9, '2026-11-23', 'livree', 'TP-LIV-2026-0010', 10),
(10, NULL, 'en_preparation', 'TP-LIV-2026-0011', 11),
(11, NULL, 'en_preparation', 'TP-LIV-2026-0012', 12);

INSERT INTO facture (id_facture, numero, date_facture, montant_ht, tva, montant_ttc, id_commande) VALUES
(1, 'FAC-2026-0001', '2026-07-12', 92800.00, 20.00, 111360.00, 1),
(2, 'FAC-2026-0002', '2026-07-27', 7900.00, 20.00, 9480.00, 2),
(3, 'FAC-2026-0003', '2026-08-16', 29700.00, 20.00, 35640.00, 3),
(4, 'FAC-2026-0004', '2026-08-31', 17400.00, 20.00, 20880.00, 4),
(5, 'FAC-2026-0005', '2026-09-14', 15025.00, 20.00, 18030.00, 5),
(6, 'FAC-2026-0007', '2026-10-11', 111800.00, 20.00, 134160.00, 7),
(7, 'FAC-2026-0008', '2026-10-25', 19900.00, 20.00, 23880.00, 8),
(8, 'FAC-2026-0009', '2026-11-09', 12320.00, 20.00, 14784.00, 9);

INSERT INTO paiement (id_paiement, montant, date_paiement, methode, statut, id_commande) VALUES
(1, 111360.00, '2026-07-14', 'Virement bancaire', 'paye', 1),
(2, 9480.00, '2026-07-29', 'Virement bancaire', 'paye', 2),
(3, 35640.00, '2026-08-18', 'Virement bancaire', 'paye', 3),
(4, 20880.00, '2026-09-02', 'Virement bancaire', 'paye', 4),
(5, 18030.00, '2026-09-16', 'Virement bancaire', 'paye', 5),
(6, 134160.00, '2026-10-13', 'Virement bancaire', 'paye', 7),
(7, 23880.00, '2026-10-27', 'Virement bancaire', 'paye', 8),
(8, 14784.00, '2026-11-11', 'Virement bancaire', 'en_attente', 9);

INSERT INTO historique_export (id_export, nom_fichier, format, date_export, id_admin) VALUES
(1, 'rapport_stock_juillet_2026.xlsx', 'xlsx', '2026-07-31', 1),
(2, 'mouvements_septembre_2026.xlsx', 'xlsx', '2026-09-30', 3),
(3, 'inventaire_novembre_2026.xlsx', 'xlsx', '2026-11-30', 1),
(4, 'alertes_stock_2026-12-18.xlsx', 'xlsx', '2026-12-18', 3);

INSERT INTO mouvement_stock (id_mouvement, type_mouvement, quantite, date_mouvement, motif, id_produit, id_utilisateur) VALUES
(1, 'entree', 35, '2026-07-01 08:00:00', 'Stock initial', 1, 1),
(2, 'entree', 58, '2026-07-01 08:00:00', 'Stock initial', 2, 1),
(3, 'entree', 30, '2026-07-01 08:00:00', 'Stock initial', 3, 1),
(4, 'entree', 35, '2026-07-01 08:00:00', 'Stock initial', 4, 1),
(5, 'entree', 35, '2026-07-01 08:00:00', 'Stock initial', 5, 1),
(6, 'entree', 32, '2026-07-01 08:00:00', 'Stock initial', 6, 1),
(7, 'entree', 17, '2026-07-01 08:00:00', 'Stock initial', 7, 1),
(8, 'entree', 26, '2026-07-01 08:00:00', 'Stock initial', 8, 1),
(9, 'entree', 29, '2026-07-01 08:00:00', 'Stock initial', 9, 1),
(10, 'entree', 33, '2026-07-01 08:00:00', 'Stock initial', 10, 1),
(11, 'entree', 33, '2026-07-01 08:00:00', 'Stock initial', 11, 1),
(12, 'entree', 34, '2026-07-01 08:00:00', 'Stock initial', 12, 1),
(13, 'entree', 32, '2026-07-01 08:00:00', 'Stock initial', 13, 1),
(14, 'entree', 21, '2026-07-01 08:00:00', 'Stock initial', 14, 1),
(15, 'entree', 28, '2026-07-01 08:00:00', 'Stock initial', 15, 1),
(16, 'entree', 21, '2026-07-01 08:00:00', 'Stock initial', 16, 1),
(17, 'entree', 39, '2026-07-01 08:00:00', 'Stock initial', 17, 1),
(18, 'entree', 47, '2026-07-01 08:00:00', 'Stock initial', 18, 1),
(19, 'entree', 25, '2026-07-01 08:00:00', 'Stock initial', 19, 1),
(20, 'entree', 55, '2026-07-01 08:00:00', 'Stock initial', 20, 1),
(21, 'entree', 29, '2026-07-01 08:00:00', 'Stock initial', 21, 1),
(22, 'entree', 44, '2026-07-01 08:00:00', 'Stock initial', 22, 1),
(23, 'entree', 17, '2026-07-01 08:00:00', 'Stock initial', 23, 1),
(24, 'entree', 62, '2026-07-01 08:00:00', 'Stock initial', 24, 1),
(25, 'entree', 10, '2026-07-11 10:00:00', 'Réception commande #1', 1, 2),
(26, 'entree', 8, '2026-07-11 10:00:00', 'Réception commande #1', 5, 2),
(27, 'entree', 20, '2026-07-26 10:00:00', 'Réception commande #2', 2, 2),
(28, 'entree', 15, '2026-07-26 10:00:00', 'Réception commande #2', 3, 2),
(29, 'entree', 10, '2026-07-26 10:00:00', 'Réception commande #2', 10, 2),
(30, 'sortie', 1, '2026-07-28 14:30:00', 'Vente', 1, 2),
(31, 'sortie', 1, '2026-07-28 14:30:00', 'Vente', 2, 4),
(32, 'sortie', 4, '2026-07-28 14:30:00', 'Utilisation interne', 3, 2),
(33, 'sortie', 4, '2026-07-28 14:30:00', 'Vente', 4, 4),
(34, 'sortie', 4, '2026-07-28 14:30:00', 'Vente', 5, 2),
(35, 'sortie', 4, '2026-07-28 14:30:00', 'Vente', 6, 4),
(36, 'sortie', 5, '2026-07-28 14:30:00', 'Vente', 7, 2),
(37, 'sortie', 2, '2026-07-28 14:30:00', 'Utilisation interne', 8, 4),
(38, 'sortie', 3, '2026-07-28 14:30:00', 'Vente', 9, 2),
(39, 'sortie', 5, '2026-07-28 14:30:00', 'Vente', 10, 4),
(40, 'sortie', 2, '2026-07-28 14:30:00', 'Vente', 11, 2),
(41, 'sortie', 4, '2026-07-28 14:30:00', 'Vente', 12, 4),
(42, 'sortie', 2, '2026-07-28 14:30:00', 'Utilisation interne', 13, 2),
(43, 'sortie', 3, '2026-07-28 14:30:00', 'Vente', 14, 4),
(44, 'sortie', 5, '2026-07-28 14:30:00', 'Vente', 15, 2),
(45, 'sortie', 5, '2026-07-28 14:30:00', 'Vente', 16, 4),
(46, 'sortie', 2, '2026-07-28 14:30:00', 'Vente', 17, 2),
(47, 'sortie', 6, '2026-07-28 14:30:00', 'Utilisation interne', 18, 4),
(48, 'sortie', 1, '2026-07-28 14:30:00', 'Vente', 19, 2),
(49, 'sortie', 1, '2026-07-28 14:30:00', 'Vente', 20, 4),
(50, 'sortie', 1, '2026-07-28 14:30:00', 'Vente', 21, 2),
(51, 'sortie', 6, '2026-07-28 14:30:00', 'Vente', 22, 4),
(52, 'sortie', 2, '2026-07-28 14:30:00', 'Utilisation interne', 23, 2),
(53, 'sortie', 6, '2026-07-28 14:30:00', 'Vente', 24, 4),
(54, 'entree', 10, '2026-08-15 10:00:00', 'Réception commande #3', 4, 2),
(55, 'entree', 8, '2026-08-15 10:00:00', 'Réception commande #3', 12, 2),
(56, 'sortie', 6, '2026-08-28 14:30:00', 'Vente', 1, 2),
(57, 'sortie', 2, '2026-08-28 14:30:00', 'Utilisation interne', 2, 4),
(58, 'sortie', 6, '2026-08-28 14:30:00', 'Vente', 3, 2),
(59, 'sortie', 1, '2026-08-28 14:30:00', 'Vente', 4, 4),
(60, 'sortie', 2, '2026-08-28 14:30:00', 'Vente', 5, 2),
(61, 'sortie', 1, '2026-08-28 14:30:00', 'Vente', 6, 4),
(62, 'sortie', 4, '2026-08-28 14:30:00', 'Utilisation interne', 7, 2),
(63, 'sortie', 4, '2026-08-28 14:30:00', 'Vente', 8, 4),
(64, 'sortie', 1, '2026-08-28 14:30:00', 'Vente', 9, 2),
(65, 'sortie', 6, '2026-08-28 14:30:00', 'Vente', 10, 4),
(66, 'sortie', 1, '2026-08-28 14:30:00', 'Vente', 11, 2),
(67, 'sortie', 4, '2026-08-28 14:30:00', 'Utilisation interne', 12, 4),
(68, 'sortie', 1, '2026-08-28 14:30:00', 'Vente', 13, 2),
(69, 'sortie', 2, '2026-08-28 14:30:00', 'Vente', 14, 4),
(70, 'sortie', 2, '2026-08-28 14:30:00', 'Vente', 15, 2),
(71, 'sortie', 2, '2026-08-28 14:30:00', 'Vente', 16, 4),
(72, 'sortie', 5, '2026-08-28 14:30:00', 'Utilisation interne', 17, 2),
(73, 'sortie', 2, '2026-08-28 14:30:00', 'Vente', 18, 4),
(74, 'sortie', 6, '2026-08-28 14:30:00', 'Vente', 19, 2),
(75, 'sortie', 4, '2026-08-28 14:30:00', 'Vente', 20, 4),
(76, 'sortie', 6, '2026-08-28 14:30:00', 'Vente', 21, 2),
(77, 'sortie', 1, '2026-08-28 14:30:00', 'Utilisation interne', 22, 4),
(78, 'sortie', 5, '2026-08-28 14:30:00', 'Vente', 23, 2),
(79, 'sortie', 6, '2026-08-28 14:30:00', 'Vente', 24, 4),
(80, 'entree', 8, '2026-08-30 10:00:00', 'Réception commande #4', 15, 2),
(81, 'entree', 20, '2026-08-30 10:00:00', 'Réception commande #4', 17, 2),
(82, 'entree', 15, '2026-09-13 10:00:00', 'Réception commande #5', 18, 2),
(83, 'entree', 25, '2026-09-13 10:00:00', 'Réception commande #5', 20, 2),
(84, 'sortie', 5, '2026-09-28 14:30:00', 'Utilisation interne', 1, 2),
(85, 'sortie', 2, '2026-09-28 14:30:00', 'Vente', 2, 4),
(86, 'sortie', 1, '2026-09-28 14:30:00', 'Vente', 3, 2),
(87, 'sortie', 2, '2026-09-28 14:30:00', 'Vente', 4, 4),
(88, 'sortie', 6, '2026-09-28 14:30:00', 'Vente', 5, 2),
(89, 'sortie', 1, '2026-09-28 14:30:00', 'Utilisation interne', 6, 4),
(90, 'sortie', 6, '2026-09-28 14:30:00', 'Vente', 7, 2),
(91, 'sortie', 5, '2026-09-28 14:30:00', 'Vente', 8, 4),
(92, 'sortie', 3, '2026-09-28 14:30:00', 'Vente', 9, 2),
(93, 'sortie', 6, '2026-09-28 14:30:00', 'Vente', 10, 4),
(94, 'sortie', 2, '2026-09-28 14:30:00', 'Utilisation interne', 11, 2),
(95, 'sortie', 2, '2026-09-28 14:30:00', 'Vente', 12, 4),
(96, 'sortie', 2, '2026-09-28 14:30:00', 'Vente', 13, 2),
(97, 'sortie', 5, '2026-09-28 14:30:00', 'Vente', 14, 4),
(98, 'sortie', 6, '2026-09-28 14:30:00', 'Vente', 15, 2),
(99, 'sortie', 5, '2026-09-28 14:30:00', 'Utilisation interne', 16, 4),
(100, 'sortie', 6, '2026-09-28 14:30:00', 'Vente', 17, 2),
(101, 'sortie', 1, '2026-09-28 14:30:00', 'Vente', 18, 4),
(102, 'sortie', 5, '2026-09-28 14:30:00', 'Vente', 19, 2),
(103, 'sortie', 1, '2026-09-28 14:30:00', 'Vente', 20, 4),
(104, 'sortie', 6, '2026-09-28 14:30:00', 'Utilisation interne', 21, 2),
(105, 'sortie', 2, '2026-09-28 14:30:00', 'Vente', 22, 4),
(106, 'sortie', 2, '2026-09-28 14:30:00', 'Vente', 23, 2),
(107, 'sortie', 2, '2026-09-28 14:30:00', 'Vente', 24, 4),
(108, 'entree', 8, '2026-10-10 10:00:00', 'Réception commande #7', 6, 2),
(109, 'entree', 6, '2026-10-10 10:00:00', 'Réception commande #7', 7, 2),
(110, 'entree', 6, '2026-10-10 10:00:00', 'Réception commande #7', 8, 2),
(111, 'entree', 10, '2026-10-24 10:00:00', 'Réception commande #8', 13, 2),
(112, 'entree', 5, '2026-10-24 10:00:00', 'Réception commande #8', 14, 2),
(113, 'sortie', 4, '2026-10-28 14:30:00', 'Vente', 1, 2),
(114, 'sortie', 4, '2026-10-28 14:30:00', 'Vente', 2, 4),
(115, 'sortie', 1, '2026-10-28 14:30:00', 'Vente', 3, 2),
(116, 'sortie', 1, '2026-10-28 14:30:00', 'Vente', 4, 4),
(117, 'sortie', 3, '2026-10-28 14:30:00', 'Utilisation interne', 5, 2),
(118, 'sortie', 5, '2026-10-28 14:30:00', 'Vente', 6, 4),
(119, 'sortie', 3, '2026-10-28 14:30:00', 'Vente', 7, 2),
(120, 'sortie', 6, '2026-10-28 14:30:00', 'Vente', 8, 4),
(121, 'sortie', 2, '2026-10-28 14:30:00', 'Vente', 9, 2),
(122, 'sortie', 4, '2026-10-28 14:30:00', 'Utilisation interne', 10, 4),
(123, 'sortie', 6, '2026-10-28 14:30:00', 'Vente', 11, 2),
(124, 'sortie', 2, '2026-10-28 14:30:00', 'Vente', 12, 4),
(125, 'sortie', 6, '2026-10-28 14:30:00', 'Vente', 13, 2),
(126, 'sortie', 5, '2026-10-28 14:30:00', 'Vente', 14, 4),
(127, 'sortie', 6, '2026-10-28 14:30:00', 'Utilisation interne', 15, 2),
(128, 'sortie', 4, '2026-10-28 14:30:00', 'Vente', 16, 4),
(129, 'sortie', 6, '2026-10-28 14:30:00', 'Vente', 17, 2),
(130, 'sortie', 6, '2026-10-28 14:30:00', 'Vente', 18, 4),
(131, 'sortie', 1, '2026-10-28 14:30:00', 'Vente', 19, 2),
(132, 'sortie', 2, '2026-10-28 14:30:00', 'Utilisation interne', 20, 4),
(133, 'sortie', 5, '2026-10-28 14:30:00', 'Vente', 21, 2),
(134, 'sortie', 3, '2026-10-28 14:30:00', 'Vente', 22, 4),
(135, 'sortie', 2, '2026-10-28 14:30:00', 'Vente', 23, 2),
(136, 'sortie', 3, '2026-10-28 14:30:00', 'Vente', 24, 4),
(137, 'entree', 10, '2026-11-08 10:00:00', 'Réception commande #9', 9, 2),
(138, 'entree', 12, '2026-11-08 10:00:00', 'Réception commande #9', 11, 2),
(139, 'entree', 8, '2026-11-23 10:00:00', 'Réception commande #10', 16, 2),
(140, 'entree', 10, '2026-11-23 10:00:00', 'Réception commande #10', 17, 2),
(141, 'sortie', 3, '2026-11-28 14:30:00', 'Vente', 1, 2),
(142, 'sortie', 2, '2026-11-28 14:30:00', 'Vente', 2, 4),
(143, 'sortie', 5, '2026-11-28 14:30:00', 'Vente', 3, 2),
(144, 'sortie', 2, '2026-11-28 14:30:00', 'Utilisation interne', 4, 4),
(145, 'sortie', 4, '2026-11-28 14:30:00', 'Vente', 5, 2),
(146, 'sortie', 4, '2026-11-28 14:30:00', 'Vente', 6, 4),
(147, 'sortie', 5, '2026-11-28 14:30:00', 'Vente', 7, 2),
(148, 'sortie', 5, '2026-11-28 14:30:00', 'Vente', 8, 4),
(149, 'sortie', 6, '2026-11-28 14:30:00', 'Utilisation interne', 9, 2),
(150, 'sortie', 5, '2026-11-28 14:30:00', 'Vente', 10, 4),
(151, 'sortie', 6, '2026-11-28 14:30:00', 'Vente', 11, 2),
(152, 'sortie', 6, '2026-11-28 14:30:00', 'Vente', 12, 4),
(153, 'sortie', 5, '2026-11-28 14:30:00', 'Vente', 13, 2),
(154, 'sortie', 4, '2026-11-28 14:30:00', 'Utilisation interne', 14, 4),
(155, 'sortie', 2, '2026-11-28 14:30:00', 'Vente', 15, 2),
(156, 'sortie', 5, '2026-11-28 14:30:00', 'Vente', 16, 4),
(157, 'sortie', 4, '2026-11-28 14:30:00', 'Vente', 17, 2),
(158, 'sortie', 6, '2026-11-28 14:30:00', 'Vente', 18, 4),
(159, 'sortie', 3, '2026-11-28 14:30:00', 'Utilisation interne', 19, 2),
(160, 'sortie', 5, '2026-11-28 14:30:00', 'Vente', 20, 4),
(161, 'sortie', 1, '2026-11-28 14:30:00', 'Vente', 21, 2),
(162, 'sortie', 4, '2026-11-28 14:30:00', 'Vente', 22, 4),
(163, 'sortie', 2, '2026-11-28 14:30:00', 'Vente', 23, 2),
(164, 'sortie', 14, '2026-12-18 14:30:00', 'Vente', 1, 2),
(165, 'sortie', 37, '2026-12-18 14:30:00', 'Vente', 2, 4),
(166, 'sortie', 24, '2026-12-18 14:30:00', 'Utilisation interne', 3, 2),
(167, 'sortie', 27, '2026-12-18 14:30:00', 'Vente', 4, 4),
(168, 'sortie', 9, '2026-12-18 14:30:00', 'Vente', 5, 2),
(169, 'sortie', 23, '2026-12-18 14:30:00', 'Vente', 6, 4),
(170, 'sortie', 3, '2026-12-18 14:30:00', 'Utilisation interne', 8, 4),
(171, 'sortie', 15, '2026-12-18 14:30:00', 'Vente', 9, 2),
(172, 'sortie', 12, '2026-12-18 14:30:00', 'Vente', 10, 4),
(173, 'sortie', 10, '2026-12-18 14:30:00', 'Vente', 11, 2),
(174, 'sortie', 21, '2026-12-18 14:30:00', 'Vente', 12, 4),
(175, 'sortie', 12, '2026-12-18 14:30:00', 'Utilisation interne', 13, 2),
(176, 'sortie', 7, '2026-12-18 14:30:00', 'Vente', 14, 4),
(177, 'sortie', 4, '2026-12-18 14:30:00', 'Vente', 15, 2),
(178, 'sortie', 6, '2026-12-18 14:30:00', 'Vente', 16, 4),
(179, 'sortie', 26, '2026-12-18 14:30:00', 'Vente', 17, 2),
(180, 'sortie', 25, '2026-12-18 14:30:00', 'Utilisation interne', 18, 4),
(181, 'sortie', 3, '2026-12-18 14:30:00', 'Vente', 19, 2),
(182, 'sortie', 35, '2026-12-18 14:30:00', 'Vente', 20, 4),
(183, 'sortie', 15, '2026-12-18 14:30:00', 'Vente', 22, 4),
(184, 'sortie', 3, '2026-12-18 14:30:00', 'Utilisation interne', 23, 2);

COMMIT;

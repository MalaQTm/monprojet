<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261220121246 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Schéma initial TechnoPlus : utilisateurs, catégories, fournisseurs, produits, mouvements, commandes, livraisons, factures, paiements, notifications, exports.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE categorie (id_categorie INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, description LONGTEXT DEFAULT NULL, UNIQUE INDEX UNIQ_497DD6346C6E55B5 (nom), PRIMARY KEY (id_categorie)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE commande (id_commande INT AUTO_INCREMENT NOT NULL, reference VARCHAR(30) NOT NULL, date_commande DATETIME NOT NULL, montant_total NUMERIC(12, 2) NOT NULL, statut VARCHAR(20) NOT NULL, commentaire LONGTEXT DEFAULT NULL, id_fournisseur INT NOT NULL, id_utilisateur INT NOT NULL, UNIQUE INDEX UNIQ_6EEAA67DAEA34913 (reference), INDEX IDX_6EEAA67D2E8C07C5 (id_fournisseur), INDEX IDX_6EEAA67D50EAE44 (id_utilisateur), PRIMARY KEY (id_commande)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE facture (id_facture INT AUTO_INCREMENT NOT NULL, numero_facture VARCHAR(30) NOT NULL, date_facture DATE NOT NULL, montant_ht NUMERIC(12, 2) NOT NULL, tva NUMERIC(12, 2) NOT NULL, montant_ttc NUMERIC(12, 2) NOT NULL, statut VARCHAR(25) NOT NULL, id_commande INT NOT NULL, UNIQUE INDEX UNIQ_FE86641038D27AB1 (numero_facture), INDEX IDX_FE8664103E314AE8 (id_commande), PRIMARY KEY (id_facture)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE fournisseur (id_fournisseur INT AUTO_INCREMENT NOT NULL, nom_entreprise VARCHAR(150) NOT NULL, nom_contact VARCHAR(100) NOT NULL, telephone VARCHAR(20) NOT NULL, email VARCHAR(180) NOT NULL, adresse LONGTEXT DEFAULT NULL, statut TINYINT NOT NULL, date_creation DATETIME NOT NULL, UNIQUE INDEX UNIQ_369ECA32C567A17 (nom_entreprise), PRIMARY KEY (id_fournisseur)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE historique_export (id_export INT AUTO_INCREMENT NOT NULL, nom_fichier VARCHAR(255) NOT NULL, format VARCHAR(10) NOT NULL, type_rapport VARCHAR(30) NOT NULL, date_debut DATE DEFAULT NULL, date_fin DATE DEFAULT NULL, nombre_lignes INT NOT NULL, date_export DATETIME NOT NULL, id_utilisateur INT NOT NULL, INDEX IDX_8BCEB6C850EAE44 (id_utilisateur), PRIMARY KEY (id_export)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ligne_commande (id_ligne INT AUTO_INCREMENT NOT NULL, quantite INT UNSIGNED NOT NULL, prix_unitaire NUMERIC(10, 2) NOT NULL, sous_total NUMERIC(12, 2) NOT NULL, id_commande INT NOT NULL, id_produit INT NOT NULL, INDEX IDX_3170B74B3E314AE8 (id_commande), INDEX IDX_3170B74BF7384557 (id_produit), PRIMARY KEY (id_ligne)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE livraison (id_livraison INT AUTO_INCREMENT NOT NULL, date_prevue DATE DEFAULT NULL, date_livraison DATETIME DEFAULT NULL, statut VARCHAR(20) NOT NULL, commentaire LONGTEXT DEFAULT NULL, id_commande INT NOT NULL, UNIQUE INDEX UNIQ_A60C9F1F3E314AE8 (id_commande), PRIMARY KEY (id_livraison)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE mouvement (id_mouvement INT AUTO_INCREMENT NOT NULL, type_mouvement VARCHAR(10) NOT NULL, quantite INT UNSIGNED NOT NULL, stock_avant INT UNSIGNED NOT NULL, stock_apres INT UNSIGNED NOT NULL, date_mouvement DATETIME NOT NULL, motif VARCHAR(100) DEFAULT NULL, commentaire LONGTEXT DEFAULT NULL, date_enregistrement DATETIME NOT NULL, id_produit INT NOT NULL, id_utilisateur INT NOT NULL, id_fournisseur INT DEFAULT NULL, id_commande INT DEFAULT NULL, INDEX idx_mouvement_date (date_mouvement), INDEX idx_mouvement_type (type_mouvement), INDEX IDX_5B51FC3EF7384557 (id_produit), INDEX IDX_5B51FC3E50EAE44 (id_utilisateur), INDEX IDX_5B51FC3E2E8C07C5 (id_fournisseur), INDEX IDX_5B51FC3E3E314AE8 (id_commande), PRIMARY KEY (id_mouvement)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE notification (id_notification INT AUTO_INCREMENT NOT NULL, titre VARCHAR(150) NOT NULL, message LONGTEXT NOT NULL, type VARCHAR(20) NOT NULL, lien VARCHAR(255) DEFAULT NULL, date_creation DATETIME NOT NULL, statut_lecture TINYINT NOT NULL, id_utilisateur INT NOT NULL, INDEX idx_notification_lecture (id_utilisateur, statut_lecture), INDEX IDX_BF5476CA50EAE44 (id_utilisateur), PRIMARY KEY (id_notification)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE paiement (id_paiement INT AUTO_INCREMENT NOT NULL, montant NUMERIC(12, 2) NOT NULL, date_paiement DATE NOT NULL, mode_paiement VARCHAR(20) NOT NULL, statut VARCHAR(20) NOT NULL, reference_operation VARCHAR(100) DEFAULT NULL, id_fournisseur INT NOT NULL, id_commande INT NOT NULL, INDEX IDX_B1DC7A1E2E8C07C5 (id_fournisseur), INDEX IDX_B1DC7A1E3E314AE8 (id_commande), PRIMARY KEY (id_paiement)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE produit (id_produit INT AUTO_INCREMENT NOT NULL, reference VARCHAR(50) NOT NULL, nom VARCHAR(150) NOT NULL, description LONGTEXT DEFAULT NULL, prix_achat NUMERIC(10, 2) NOT NULL, prix_vente NUMERIC(10, 2) NOT NULL, quantite INT UNSIGNED NOT NULL, seuil_alerte INT UNSIGNED NOT NULL, statut TINYINT NOT NULL, date_creation DATETIME NOT NULL, date_modification DATETIME DEFAULT NULL, id_categorie INT NOT NULL, id_fournisseur INT DEFAULT NULL, UNIQUE INDEX UNIQ_29A5EC27AEA34913 (reference), INDEX idx_produit_nom (nom), INDEX IDX_29A5EC27C9486A13 (id_categorie), INDEX IDX_29A5EC272E8C07C5 (id_fournisseur), PRIMARY KEY (id_produit)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE utilisateur (id_utilisateur INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, email VARCHAR(180) NOT NULL, mot_de_passe VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL, statut TINYINT NOT NULL, date_creation DATETIME NOT NULL, derniere_connexion DATETIME DEFAULT NULL, id_fournisseur INT DEFAULT NULL, UNIQUE INDEX UNIQ_1D1C63B3E7927C74 (email), INDEX IDX_1D1C63B32E8C07C5 (id_fournisseur), PRIMARY KEY (id_utilisateur)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE commande ADD CONSTRAINT FK_6EEAA67D2E8C07C5 FOREIGN KEY (id_fournisseur) REFERENCES fournisseur (id_fournisseur) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE commande ADD CONSTRAINT FK_6EEAA67D50EAE44 FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE facture ADD CONSTRAINT FK_FE8664103E314AE8 FOREIGN KEY (id_commande) REFERENCES commande (id_commande) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE historique_export ADD CONSTRAINT FK_8BCEB6C850EAE44 FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE ligne_commande ADD CONSTRAINT FK_3170B74B3E314AE8 FOREIGN KEY (id_commande) REFERENCES commande (id_commande) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE ligne_commande ADD CONSTRAINT FK_3170B74BF7384557 FOREIGN KEY (id_produit) REFERENCES produit (id_produit) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE livraison ADD CONSTRAINT FK_A60C9F1F3E314AE8 FOREIGN KEY (id_commande) REFERENCES commande (id_commande) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE mouvement ADD CONSTRAINT FK_5B51FC3EF7384557 FOREIGN KEY (id_produit) REFERENCES produit (id_produit) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE mouvement ADD CONSTRAINT FK_5B51FC3E50EAE44 FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE mouvement ADD CONSTRAINT FK_5B51FC3E2E8C07C5 FOREIGN KEY (id_fournisseur) REFERENCES fournisseur (id_fournisseur) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE mouvement ADD CONSTRAINT FK_5B51FC3E3E314AE8 FOREIGN KEY (id_commande) REFERENCES commande (id_commande) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CA50EAE44 FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE paiement ADD CONSTRAINT FK_B1DC7A1E2E8C07C5 FOREIGN KEY (id_fournisseur) REFERENCES fournisseur (id_fournisseur) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE paiement ADD CONSTRAINT FK_B1DC7A1E3E314AE8 FOREIGN KEY (id_commande) REFERENCES commande (id_commande) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE produit ADD CONSTRAINT FK_29A5EC27C9486A13 FOREIGN KEY (id_categorie) REFERENCES categorie (id_categorie) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE produit ADD CONSTRAINT FK_29A5EC272E8C07C5 FOREIGN KEY (id_fournisseur) REFERENCES fournisseur (id_fournisseur) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE utilisateur ADD CONSTRAINT FK_1D1C63B32E8C07C5 FOREIGN KEY (id_fournisseur) REFERENCES fournisseur (id_fournisseur) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commande DROP FOREIGN KEY FK_6EEAA67D2E8C07C5');
        $this->addSql('ALTER TABLE commande DROP FOREIGN KEY FK_6EEAA67D50EAE44');
        $this->addSql('ALTER TABLE facture DROP FOREIGN KEY FK_FE8664103E314AE8');
        $this->addSql('ALTER TABLE historique_export DROP FOREIGN KEY FK_8BCEB6C850EAE44');
        $this->addSql('ALTER TABLE ligne_commande DROP FOREIGN KEY FK_3170B74B3E314AE8');
        $this->addSql('ALTER TABLE ligne_commande DROP FOREIGN KEY FK_3170B74BF7384557');
        $this->addSql('ALTER TABLE livraison DROP FOREIGN KEY FK_A60C9F1F3E314AE8');
        $this->addSql('ALTER TABLE mouvement DROP FOREIGN KEY FK_5B51FC3EF7384557');
        $this->addSql('ALTER TABLE mouvement DROP FOREIGN KEY FK_5B51FC3E50EAE44');
        $this->addSql('ALTER TABLE mouvement DROP FOREIGN KEY FK_5B51FC3E2E8C07C5');
        $this->addSql('ALTER TABLE mouvement DROP FOREIGN KEY FK_5B51FC3E3E314AE8');
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CA50EAE44');
        $this->addSql('ALTER TABLE paiement DROP FOREIGN KEY FK_B1DC7A1E2E8C07C5');
        $this->addSql('ALTER TABLE paiement DROP FOREIGN KEY FK_B1DC7A1E3E314AE8');
        $this->addSql('ALTER TABLE produit DROP FOREIGN KEY FK_29A5EC27C9486A13');
        $this->addSql('ALTER TABLE produit DROP FOREIGN KEY FK_29A5EC272E8C07C5');
        $this->addSql('ALTER TABLE utilisateur DROP FOREIGN KEY FK_1D1C63B32E8C07C5');
        $this->addSql('DROP TABLE categorie');
        $this->addSql('DROP TABLE commande');
        $this->addSql('DROP TABLE facture');
        $this->addSql('DROP TABLE fournisseur');
        $this->addSql('DROP TABLE historique_export');
        $this->addSql('DROP TABLE ligne_commande');
        $this->addSql('DROP TABLE livraison');
        $this->addSql('DROP TABLE mouvement');
        $this->addSql('DROP TABLE notification');
        $this->addSql('DROP TABLE paiement');
        $this->addSql('DROP TABLE produit');
        $this->addSql('DROP TABLE utilisateur');
        $this->addSql('DROP TABLE messenger_messages');
    }
}

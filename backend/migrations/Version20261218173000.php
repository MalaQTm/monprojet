<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218173000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Additive admin, supplier, product, alert, audit, and order workflow fields.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE utilisateur ADD must_change_password TINYINT(1) NOT NULL DEFAULT 0');

        $this->addSql(
            'ALTER TABLE produit
                ADD reference VARCHAR(40) DEFAULT NULL,
                ADD prix_achat DECIMAL(10,2) DEFAULT NULL,
                ADD id_fournisseur INT DEFAULT NULL,
                ADD actif TINYINT(1) NOT NULL DEFAULT 1'
        );
        $this->addSql("UPDATE produit SET reference = CONCAT('TP-', LPAD(id_produit, 6, '0'))");
        $this->addSql(
            'UPDATE produit p
             SET p.prix_achat = COALESCE(
                (SELECT ROUND(AVG(l.prix_unitaire), 2)
                 FROM ligne_commande l
                 WHERE l.id_produit = p.id_produit),
                0
             )'
        );
        $this->addSql(
            'UPDATE produit p
             SET p.id_fournisseur = (
                SELECT c.id_utilisateur
                FROM ligne_commande l
                INNER JOIN commande c ON c.id_commande = l.id_commande
                WHERE l.id_produit = p.id_produit AND c.id_utilisateur IS NOT NULL
                GROUP BY c.id_utilisateur
                ORDER BY COUNT(*) DESC, MAX(c.date_commande) DESC
                LIMIT 1
             )'
        );
        $this->addSql(
            'ALTER TABLE produit
                MODIFY reference VARCHAR(40) NOT NULL,
                MODIFY prix_achat DECIMAL(10,2) NOT NULL DEFAULT 0,
                ADD UNIQUE INDEX UNIQ_PRODUIT_REFERENCE (reference),
                ADD INDEX IDX_PRODUIT_FOURNISSEUR (id_fournisseur),
                ADD CONSTRAINT FK_PRODUIT_FOURNISSEUR FOREIGN KEY (id_fournisseur)
                    REFERENCES fournisseur (id_fournisseur) ON DELETE SET NULL'
        );

        $this->addSql(
            'ALTER TABLE fournisseur
                ADD raison_sociale VARCHAR(150) DEFAULT NULL,
                ADD ice VARCHAR(30) DEFAULT NULL,
                ADD personne_contact VARCHAR(100) DEFAULT NULL,
                ADD telephone VARCHAR(30) DEFAULT NULL,
                ADD email_professionnel VARCHAR(150) DEFAULT NULL,
                ADD adresse VARCHAR(255) DEFAULT NULL,
                ADD ville VARCHAR(100) DEFAULT NULL,
                ADD actif TINYINT(1) NOT NULL DEFAULT 1'
        );
        $this->addSql(
            'UPDATE fournisseur f
             INNER JOIN utilisateur u ON u.id_utilisateur = f.id_fournisseur
             SET f.raison_sociale = u.nom,
                 f.personne_contact = u.prenom,
                 f.email_professionnel = u.email,
                 f.actif = u.statut'
        );
        $this->addSql(
            'ALTER TABLE fournisseur
                MODIFY raison_sociale VARCHAR(150) NOT NULL,
                MODIFY personne_contact VARCHAR(100) NOT NULL,
                MODIFY email_professionnel VARCHAR(150) NOT NULL,
                ADD UNIQUE INDEX UNIQ_FOURNISSEUR_ICE (ice),
                ADD UNIQUE INDEX UNIQ_FOURNISSEUR_EMAIL (email_professionnel)'
        );

        $this->addSql(
            'ALTER TABLE commande
                ADD reference VARCHAR(40) DEFAULT NULL,
                ADD etape TINYINT UNSIGNED NOT NULL DEFAULT 1,
                ADD date_expedition_prevue DATE DEFAULT NULL'
        );
        $this->addSql(
            "UPDATE commande
             SET reference = CONCAT('CMD-', YEAR(date_commande), '-', LPAD(id_commande, 6, '0'))"
        );
        $this->addSql(
            "UPDATE commande c
             SET etape = CASE
                WHEN EXISTS (SELECT 1 FROM paiement p WHERE p.id_commande = c.id_commande AND p.statut = 'paye') THEN 7
                WHEN EXISTS (SELECT 1 FROM facture f WHERE f.id_commande = c.id_commande) THEN 6
                WHEN c.statut = 'livree' THEN 5
                WHEN c.statut = 'validee' THEN 3
                ELSE 2
             END"
        );
        $this->addSql(
            'ALTER TABLE commande
                MODIFY reference VARCHAR(40) NOT NULL,
                ADD UNIQUE INDEX UNIQ_COMMANDE_REFERENCE (reference)'
        );

        $this->addSql(
            'CREATE TABLE commande_etape_historique (
                id_etape BIGINT AUTO_INCREMENT NOT NULL,
                id_commande INT NOT NULL,
                etape TINYINT UNSIGNED NOT NULL,
                commentaire VARCHAR(500) DEFAULT NULL,
                id_utilisateur INT DEFAULT NULL,
                date_etape DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id_etape),
                INDEX IDX_ETAPE_COMMANDE_DATE (id_commande, date_etape),
                INDEX IDX_ETAPE_UTILISATEUR (id_utilisateur),
                CONSTRAINT FK_ETAPE_COMMANDE FOREIGN KEY (id_commande) REFERENCES commande (id_commande) ON DELETE CASCADE,
                CONSTRAINT FK_ETAPE_UTILISATEUR FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE SET NULL
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $this->addSql(
            "INSERT INTO commande_etape_historique (id_commande, etape, commentaire)
             SELECT id_commande, etape, 'Étape importée depuis les données existantes' FROM commande"
        );

        $this->addSql('ALTER TABLE mouvement_stock ADD id_fournisseur INT DEFAULT NULL, ADD INDEX IDX_MOUVEMENT_FOURNISSEUR (id_fournisseur)');
        $this->addSql(
            'ALTER TABLE mouvement_stock
                ADD CONSTRAINT FK_MOUVEMENT_FOURNISSEUR FOREIGN KEY (id_fournisseur)
                    REFERENCES fournisseur (id_fournisseur) ON DELETE SET NULL'
        );

        $this->addSql(
            'CREATE TABLE historique_alerte (
                id_alerte BIGINT AUTO_INCREMENT NOT NULL,
                id_produit INT NOT NULL,
                quantite_entree INT NOT NULL,
                seuil_entree INT NOT NULL,
                date_debut DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                date_fin DATETIME DEFAULT NULL,
                PRIMARY KEY (id_alerte),
                INDEX IDX_ALERTE_PRODUIT_DATE (id_produit, date_debut),
                CONSTRAINT FK_ALERTE_PRODUIT FOREIGN KEY (id_produit) REFERENCES produit (id_produit) ON DELETE CASCADE
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $this->addSql(
            'INSERT INTO historique_alerte (id_produit, quantite_entree, seuil_entree, date_debut)
             SELECT id_produit, stock_actuel, stock_min, CURRENT_TIMESTAMP
             FROM produit WHERE stock_actuel <= stock_min'
        );

        $this->addSql(
            'CREATE TABLE notification (
                id_notification BIGINT AUTO_INCREMENT NOT NULL,
                id_utilisateur INT NOT NULL,
                type VARCHAR(40) NOT NULL,
                message VARCHAR(500) NOT NULL,
                entite VARCHAR(40) DEFAULT NULL,
                id_entite INT DEFAULT NULL,
                lu TINYINT(1) NOT NULL DEFAULT 0,
                date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id_notification),
                INDEX IDX_NOTIFICATION_USER_READ (id_utilisateur, lu, date_creation),
                CONSTRAINT FK_NOTIFICATION_USER FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $this->addSql(
            'CREATE TABLE journal_audit (
                id_audit BIGINT AUTO_INCREMENT NOT NULL,
                id_utilisateur INT DEFAULT NULL,
                email VARCHAR(150) DEFAULT NULL,
                action VARCHAR(80) NOT NULL,
                entite VARCHAR(60) DEFAULT NULL,
                id_entite INT DEFAULT NULL,
                details TEXT DEFAULT NULL,
                adresse_ip VARCHAR(45) DEFAULT NULL,
                date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id_audit),
                INDEX IDX_AUDIT_DATE (date_action),
                INDEX IDX_AUDIT_USER_DATE (id_utilisateur, date_action),
                CONSTRAINT FK_AUDIT_USER FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE SET NULL
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE journal_audit');
        $this->addSql('DROP TABLE notification');
        $this->addSql('DROP TABLE historique_alerte');
        $this->addSql('ALTER TABLE mouvement_stock DROP FOREIGN KEY FK_MOUVEMENT_FOURNISSEUR, DROP INDEX IDX_MOUVEMENT_FOURNISSEUR, DROP id_fournisseur');
        $this->addSql('DROP TABLE commande_etape_historique');
        $this->addSql('ALTER TABLE commande DROP INDEX UNIQ_COMMANDE_REFERENCE, DROP reference, DROP etape, DROP date_expedition_prevue');
        $this->addSql('ALTER TABLE fournisseur DROP INDEX UNIQ_FOURNISSEUR_ICE, DROP INDEX UNIQ_FOURNISSEUR_EMAIL, DROP raison_sociale, DROP ice, DROP personne_contact, DROP telephone, DROP email_professionnel, DROP adresse, DROP ville, DROP actif');
        $this->addSql('ALTER TABLE produit DROP FOREIGN KEY FK_PRODUIT_FOURNISSEUR, DROP INDEX UNIQ_PRODUIT_REFERENCE, DROP INDEX IDX_PRODUIT_FOURNISSEUR, DROP reference, DROP prix_achat, DROP id_fournisseur, DROP actif');
        $this->addSql('ALTER TABLE utilisateur DROP must_change_password');
    }
}

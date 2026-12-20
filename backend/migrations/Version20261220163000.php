<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220163000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Enregistre la date de la relance automatique des livraisons en retard.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE livraison ADD date_relance_automatique_envoyee_le DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE livraison DROP date_relance_automatique_envoyee_le');
    }
}

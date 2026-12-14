<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Carte cadeau achetée « sur place » : à régler à l'atelier avant usage. */
final class Version20261214162015 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Carte cadeau : colonne a_regler';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE carte_cadeau ADD a_regler TINYINT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE carte_cadeau DROP a_regler');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}

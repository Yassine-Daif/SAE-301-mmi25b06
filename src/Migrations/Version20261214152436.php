<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Date du dernier enregistrement de « Mes informations ». */
final class Version20261214152436 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Utilisateur : date de modification des informations';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE utilisateur ADD informations_modifiees_le DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE utilisateur DROP informations_modifiees_le');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}

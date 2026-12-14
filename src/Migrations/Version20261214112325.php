<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Table des pages du constructeur, créée jusqu'ici seulement en local par schema:update. */
final class Version20261214112325 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Pages du constructeur';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE page (
                id INT AUTO_INCREMENT NOT NULL,
                titre VARCHAR(120) NOT NULL,
                slug VARCHAR(120) NOT NULL,
                univers VARCHAR(20) NOT NULL,
                blocs JSON NOT NULL,
                publiee TINYINT NOT NULL,
                refait VARCHAR(60) DEFAULT NULL,
                modifiee_le DATETIME NOT NULL,
                UNIQUE INDEX UNIQ_140AB620989D9B62 (slug),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE page');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}

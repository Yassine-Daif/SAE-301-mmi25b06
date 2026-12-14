<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Messages du formulaire de contact. */
final class Version20261214120245 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Messages du formulaire de contact';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE message_contact (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, email VARCHAR(180) NOT NULL, sujet VARCHAR(20) NOT NULL, message LONGTEXT NOT NULL, envoye_le DATETIME NOT NULL, lu TINYINT NOT NULL, reponse LONGTEXT DEFAULT NULL, repondu_le DATETIME DEFAULT NULL, INDEX idx_message_contact_lu (lu), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE message_contact');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}

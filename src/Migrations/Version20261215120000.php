<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Aligne les tarifs sur le dossier et la présentation orale :
 * Duo 4-5 ans à 60 €, et un tarif « Deux adultes » à 140 € pour les ateliers adultes.
 */
final class Version20261215120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tarifs : Duo 4-5 ans à 60 €, ajout de Deux adultes à 140 €';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE tarif SET prix = 6000 WHERE code = 'duo_4_5'");
        $this->addSql("UPDATE tarif SET ordre = ordre + 1 WHERE ordre > (SELECT o FROM (SELECT ordre AS o FROM tarif WHERE code = 'adulte') AS a)");
        $this->addSql("INSERT INTO tarif (libelle, code, critere, prix, nb_places, nb_enfants, nb_adultes, ordre, actif)
            SELECT 'Deux adultes', 'adultes_duo', 'Deux personnes à partir de 12 ans, sur le même plan de travail.', 14000, 2, 0, 2, ordre + 1, 1
            FROM tarif WHERE code = 'adulte'");
        // Chaque atelier qui propose la place adulte propose aussi la place pour deux.
        $this->addSql("INSERT INTO activite_tarif (activite_id, tarif_id)
            SELECT at.activite_id, (SELECT id FROM tarif WHERE code = 'adultes_duo')
            FROM activite_tarif at JOIN tarif t ON t.id = at.tarif_id WHERE t.code = 'adulte'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM activite_tarif WHERE tarif_id = (SELECT id FROM tarif WHERE code = 'adultes_duo')");
        $this->addSql("UPDATE tarif SET ordre = ordre - 1 WHERE ordre > (SELECT o FROM (SELECT ordre AS o FROM tarif WHERE code = 'adultes_duo') AS a)");
        $this->addSql("DELETE FROM tarif WHERE code = 'adultes_duo'");
        $this->addSql("UPDATE tarif SET prix = 5200 WHERE code = 'duo_4_5'");
    }

    public function isTransactional(): bool
    {
        return false;
    }
}

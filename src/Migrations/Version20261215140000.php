<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Aligne l'atelier express sur le dossier : il dure 1 h, et il n'a plus lieu le vendredi,
 * jour des préparations. Le créneau du vendredi passe au mercredi de la même semaine, à la même heure.
 * Un créneau qui a déjà des réservations ne bouge pas.
 */
final class Version20261215140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Atelier express : 1 h, et plus de créneau le vendredi';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE activite SET duree_minutes = 60, deroule = 'Atelier 50 min, emballage 10 min.' WHERE titre = 'Truffes express du soir'");
        // MySQL applique les affectations de gauche à droite : « fin » part du nouveau « debut ».
        $this->addSql("UPDATE creneau SET debut = debut - INTERVAL 2 DAY, fin = debut + INTERVAL 60 MINUTE
            WHERE DAYOFWEEK(debut) = 6
            AND activite_id IN (SELECT id FROM activite WHERE titre = 'Truffes express du soir')
            AND NOT EXISTS (SELECT 1 FROM reservation r WHERE r.creneau_id = creneau.id)");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE activite SET duree_minutes = 90, deroule = 'Atelier 75 min, emballage 15 min.' WHERE titre = 'Truffes express du soir'");
    }

    public function isTransactional(): bool
    {
        return false;
    }
}

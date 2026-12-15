<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Messages de contact d'exemple, pour montrer la boîte de réception du back-office pendant la soutenance.
 * Ce sont les messages des fixtures (AppFixtures::chargerMessages). Rien n'est ajouté si la boîte contient déjà un message.
 */
final class Version20261215160000 extends AbstractMigration
{
    private const MESSAGES = [
        ['Nadia Benali', 'nadia@exemple.fr', 'reservation', "Bonjour, je travaille le mercredi. Est-ce que ma mère peut accompagner mon fils de 5 ans à l'atelier duo à ma place ?", '-40 minutes', null],
        ['Claire Martin', 'claire@exemple.fr', 'groupe', "Bonjour, peut-on fêter l'anniversaire de ma fille (8 ans) à l'atelier un samedi, avec 8 enfants ? Merci !", '-3 hours', null],
        ['Hugo Lambert', 'hugo@exemple.fr', 'boutique', "Bonjour, j'ai commandé un kit cookies samedi. Je peux venir le chercher à l'atelier plutôt qu'attendre la livraison ?", '-1 day', null],
        ['Paul Durand', 'paul@exemple.fr', 'reservation', "Bonjour, mon fils est allergique aux fruits à coque. Peut-il faire l'atelier cookies ?", '-2 days', "Bonjour, oui : l'atelier cookies n'utilise pas de fruits à coque. Signalez l'allergie au moment de réserver, l'animatrice sera prévenue."],
        ['Julie Moreau', 'julie.dieteticienne@exemple.fr', 'autre', "Bonjour, je suis diététicienne à Troyes. J'aimerais animer une soirée sur les goûters de sportif avec vous. On peut en parler ?", '-4 days', 'Bonjour Julie, avec plaisir ! Je vous appelle cette semaine pour fixer un jeudi soir. Claire'],
    ];

    public function getDescription(): string
    {
        return 'Messages de contact d\'exemple si la boîte est vide';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf((int) $this->connection->fetchOne('SELECT COUNT(*) FROM message_contact') > 0, 'La boîte contient déjà des messages.');

        foreach (self::MESSAGES as [$nom, $email, $sujet, $message, $quand, $reponse]) {
            $envoye = new \DateTimeImmutable($quand);
            $this->addSql(
                'INSERT INTO message_contact (nom, email, sujet, message, envoye_le, lu, reponse, repondu_le) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$nom, $email, $sujet, $message, $envoye->format('Y-m-d H:i:s'), null === $reponse ? 0 : 1, $reponse, null === $reponse ? null : $envoye->modify('+2 hours')->format('Y-m-d H:i:s')],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM message_contact WHERE email IN ('nadia@exemple.fr', 'claire@exemple.fr', 'hugo@exemple.fr', 'paul@exemple.fr', 'julie.dieteticienne@exemple.fr')");
    }
}

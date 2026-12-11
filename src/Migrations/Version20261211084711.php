<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261211084711 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE activite (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(120) NOT NULL, slug VARCHAR(140) NOT NULL, accroche VARCHAR(255) NOT NULL, description LONGTEXT NOT NULL, public VARCHAR(20) NOT NULL, niveau VARCHAR(20) NOT NULL, duree_minutes INT NOT NULL, image VARCHAR(255) DEFAULT NULL, deroule LONGTEXT DEFAULT NULL, allergenes VARCHAR(255) DEFAULT NULL, animateur VARCHAR(120) DEFAULT NULL, a_emporter VARCHAR(255) DEFAULT NULL, age_min INT DEFAULT NULL, age_max INT DEFAULT NULL, accompagnement_obligatoire TINYINT NOT NULL, info_parents VARCHAR(255) DEFAULT NULL, bio TINYINT NOT NULL, sucre_en_moins INT DEFAULT NULL, actif TINYINT NOT NULL, recette_id INT DEFAULT NULL, partenaire_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_B8755515989D9B62 (slug), INDEX IDX_B875551589312FE9 (recette_id), INDEX IDX_B875551598DE13AC (partenaire_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE activite_tarif (activite_id INT NOT NULL, tarif_id INT NOT NULL, INDEX IDX_B00D49C09B0F88B1 (activite_id), INDEX IDX_B00D49C0357C0A59 (tarif_id), PRIMARY KEY (activite_id, tarif_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE badge (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(80) NOT NULL, description VARCHAR(255) NOT NULL, indice VARCHAR(255) DEFAULT NULL, icone VARCHAR(16) NOT NULL, type VARCHAR(20) NOT NULL, seuil_recettes INT DEFAULT NULL, ordre INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE badge_obtenu (id INT AUTO_INCREMENT NOT NULL, date_obtention DATETIME NOT NULL, profil_id INT NOT NULL, badge_id INT NOT NULL, UNIQUE INDEX uniq_profil_badge (profil_id, badge_id), INDEX IDX_E87E66DE275ED078 (profil_id), INDEX IDX_E87E66DEF7A2C2FC (badge_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE carte_cadeau (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(30) NOT NULL, montant_initial INT NOT NULL, solde INT NOT NULL, destinataire VARCHAR(80) NOT NULL, email_destinataire VARCHAR(180) DEFAULT NULL, message LONGTEXT DEFAULT NULL, libelle VARCHAR(120) NOT NULL, envoi VARCHAR(20) NOT NULL, date_achat DATETIME NOT NULL, date_expiration DATETIME NOT NULL, acheteur_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_2BC5545177153098 (code), INDEX IDX_2BC5545196A7BB5F (acheteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE categorie (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(80) NOT NULL, slug VARCHAR(100) NOT NULL, ordre INT NOT NULL, UNIQUE INDEX UNIQ_497DD634989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE commande (id INT AUTO_INCREMENT NOT NULL, numero VARCHAR(30) NOT NULL, date_commande DATETIME NOT NULL, statut VARCHAR(20) NOT NULL, total INT NOT NULL, mode_paiement VARCHAR(20) NOT NULL, utilisateur_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_6EEAA67DF55AE19E (numero), INDEX idx_commande_statut (statut), INDEX IDX_6EEAA67DFB88E14F (utilisateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE creneau (id INT AUTO_INCREMENT NOT NULL, debut DATETIME NOT NULL, fin DATETIME NOT NULL, capacite INT NOT NULL, enfants_max INT DEFAULT NULL, age_min INT DEFAULT NULL, accompagnement_obligatoire TINYINT DEFAULT NULL, date_limite_reservation DATETIME DEFAULT NULL, delai_annulation_heures INT NOT NULL, liste_attente_max INT NOT NULL, animateur VARCHAR(120) DEFAULT NULL, statut VARCHAR(20) NOT NULL, activite_id INT NOT NULL, INDEX idx_creneau_debut (debut), INDEX IDX_F9668B5F9B0F88B1 (activite_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE defi (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(120) NOT NULL, consigne VARCHAR(255) NOT NULL, astuce VARCHAR(255) DEFAULT NULL, image VARCHAR(255) DEFAULT NULL, date_debut DATE NOT NULL, date_fin DATE NOT NULL, recette_id INT DEFAULT NULL, badge_id INT DEFAULT NULL, INDEX IDX_DCD5A35E89312FE9 (recette_id), INDEX IDX_DCD5A35EF7A2C2FC (badge_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE demande_enfant (id INT AUTO_INCREMENT NOT NULL, statut VARCHAR(20) NOT NULL, date_demande DATETIME NOT NULL, profil_id INT NOT NULL, activite_id INT NOT NULL, INDEX IDX_76F34A4D275ED078 (profil_id), INDEX IDX_76F34A4D9B0F88B1 (activite_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE etape_recette (id INT AUTO_INCREMENT NOT NULL, ordre INT NOT NULL, texte VARCHAR(255) NOT NULL, texte_duo VARCHAR(160) DEFAULT NULL, ingredients LONGTEXT DEFAULT NULL, minuteur_secondes INT DEFAULT NULL, astuce VARCHAR(255) DEFAULT NULL, media VARCHAR(255) DEFAULT NULL, aide_adulte TINYINT NOT NULL, recette_id INT NOT NULL, INDEX IDX_12D2C04B89312FE9 (recette_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ligne_commande (id INT AUTO_INCREMENT NOT NULL, libelle VARCHAR(120) NOT NULL, quantite INT NOT NULL, prix_unitaire INT NOT NULL, commande_id INT NOT NULL, produit_id INT DEFAULT NULL, INDEX IDX_3170B74B82EA2E54 (commande_id), INDEX IDX_3170B74BF347EFB (produit_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ligne_reservation (id INT AUTO_INCREMENT NOT NULL, libelle VARCHAR(80) NOT NULL, quantite INT NOT NULL, prix_unitaire INT NOT NULL, reservation_id INT NOT NULL, tarif_id INT DEFAULT NULL, INDEX IDX_212D8962B83297E7 (reservation_id), INDEX IDX_212D8962357C0A59 (tarif_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE partenaire (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, metier VARCHAR(120) NOT NULL, description LONGTEXT NOT NULL, lien VARCHAR(255) DEFAULT NULL, image VARCHAR(255) DEFAULT NULL, visible TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE participant (id INT AUTO_INCREMENT NOT NULL, prenom VARCHAR(60) NOT NULL, enfant TINYINT NOT NULL, age INT DEFAULT NULL, present TINYINT NOT NULL, reservation_id INT NOT NULL, profil_id INT DEFAULT NULL, INDEX IDX_D79F6B11B83297E7 (reservation_id), INDEX IDX_D79F6B11275ED078 (profil_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE produit (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, slug VARCHAR(140) NOT NULL, description LONGTEXT NOT NULL, prix INT NOT NULL, stock INT NOT NULL, image VARCHAR(255) DEFAULT NULL, actif TINYINT NOT NULL, en_avant TINYINT NOT NULL, categorie_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_29A5EC27989D9B62 (slug), INDEX IDX_29A5EC27BCF5E72D (categorie_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE profil (id INT AUTO_INCREMENT NOT NULL, prenom VARCHAR(60) NOT NULL, type VARCHAR(20) NOT NULL, date_naissance DATETIME DEFAULT NULL, avatar VARCHAR(16) DEFAULT NULL, utilisateur_id INT NOT NULL, INDEX IDX_E6D6B297FB88E14F (utilisateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE recette (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(120) NOT NULL, slug VARCHAR(140) NOT NULL, resume VARCHAR(255) NOT NULL, image VARCHAR(255) DEFAULT NULL, duree_minutes INT NOT NULL, difficulte INT NOT NULL, portions INT NOT NULL, ingredients LONGTEXT NOT NULL, sucre_en_moins INT DEFAULT NULL, secret_du_chef VARCHAR(255) DEFAULT NULL, visible_enfants TINYINT NOT NULL, visible_grands TINYINT NOT NULL, badge_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_49BB6390989D9B62 (slug), INDEX IDX_49BB6390F7A2C2FC (badge_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE recette_terminee (id INT AUTO_INCREMENT NOT NULL, date DATETIME NOT NULL, profil_id INT NOT NULL, recette_id INT NOT NULL, INDEX IDX_22DF8819275ED078 (profil_id), INDEX IDX_22DF881989312FE9 (recette_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reduction (id INT AUTO_INCREMENT NOT NULL, libelle VARCHAR(120) NOT NULL, regle VARCHAR(20) NOT NULL, code VARCHAR(40) DEFAULT NULL, mode VARCHAR(20) NOT NULL, valeur INT NOT NULL, date_fin DATETIME DEFAULT NULL, utilisations_max INT DEFAULT NULL, utilisations INT NOT NULL, actif TINYINT NOT NULL, partenaire_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_B1E7546877153098 (code), INDEX IDX_B1E7546898DE13AC (partenaire_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reservation (id INT AUTO_INCREMENT NOT NULL, numero VARCHAR(30) NOT NULL, statut VARCHAR(20) NOT NULL, date_creation DATETIME NOT NULL, nb_places INT NOT NULL, nb_enfants INT NOT NULL, montant_brut INT NOT NULL, montant_reduction INT NOT NULL, montant_total INT NOT NULL, code_reduction VARCHAR(40) DEFAULT NULL, mode_paiement VARCHAR(20) DEFAULT NULL, date_paiement DATETIME DEFAULT NULL, remarques LONGTEXT DEFAULT NULL, nb_reports INT NOT NULL, date_annulation DATETIME DEFAULT NULL, expiration_proposition DATETIME DEFAULT NULL, montant_rembourse INT NOT NULL, utilisateur_id INT NOT NULL, creneau_id INT NOT NULL, carte_cadeau_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_42C84955F55AE19E (numero), INDEX idx_reservation_statut (statut), INDEX IDX_42C84955FB88E14F (utilisateur_id), INDEX IDX_42C849557D0729A9 (creneau_id), INDEX IDX_42C849553EE62FF3 (carte_cadeau_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tarif (id INT AUTO_INCREMENT NOT NULL, libelle VARCHAR(80) NOT NULL, code VARCHAR(40) NOT NULL, critere VARCHAR(255) NOT NULL, prix INT NOT NULL, nb_places INT NOT NULL, nb_enfants INT NOT NULL, nb_adultes INT NOT NULL, ordre INT NOT NULL, actif TINYINT NOT NULL, UNIQUE INDEX UNIQ_E7189C977153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE utilisateur (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, prenom VARCHAR(80) NOT NULL, nom VARCHAR(80) NOT NULL, telephone VARCHAR(20) DEFAULT NULL, code_parent VARCHAR(255) DEFAULT NULL, date_inscription DATETIME NOT NULL, UNIQUE INDEX UNIQ_1D1C63B3E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE activite ADD CONSTRAINT FK_B875551589312FE9 FOREIGN KEY (recette_id) REFERENCES recette (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE activite ADD CONSTRAINT FK_B875551598DE13AC FOREIGN KEY (partenaire_id) REFERENCES partenaire (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE activite_tarif ADD CONSTRAINT FK_B00D49C09B0F88B1 FOREIGN KEY (activite_id) REFERENCES activite (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE activite_tarif ADD CONSTRAINT FK_B00D49C0357C0A59 FOREIGN KEY (tarif_id) REFERENCES tarif (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE badge_obtenu ADD CONSTRAINT FK_E87E66DE275ED078 FOREIGN KEY (profil_id) REFERENCES profil (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE badge_obtenu ADD CONSTRAINT FK_E87E66DEF7A2C2FC FOREIGN KEY (badge_id) REFERENCES badge (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE carte_cadeau ADD CONSTRAINT FK_2BC5545196A7BB5F FOREIGN KEY (acheteur_id) REFERENCES utilisateur (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE commande ADD CONSTRAINT FK_6EEAA67DFB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE creneau ADD CONSTRAINT FK_F9668B5F9B0F88B1 FOREIGN KEY (activite_id) REFERENCES activite (id)');
        $this->addSql('ALTER TABLE defi ADD CONSTRAINT FK_DCD5A35E89312FE9 FOREIGN KEY (recette_id) REFERENCES recette (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE defi ADD CONSTRAINT FK_DCD5A35EF7A2C2FC FOREIGN KEY (badge_id) REFERENCES badge (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE demande_enfant ADD CONSTRAINT FK_76F34A4D275ED078 FOREIGN KEY (profil_id) REFERENCES profil (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE demande_enfant ADD CONSTRAINT FK_76F34A4D9B0F88B1 FOREIGN KEY (activite_id) REFERENCES activite (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE etape_recette ADD CONSTRAINT FK_12D2C04B89312FE9 FOREIGN KEY (recette_id) REFERENCES recette (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE ligne_commande ADD CONSTRAINT FK_3170B74B82EA2E54 FOREIGN KEY (commande_id) REFERENCES commande (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE ligne_commande ADD CONSTRAINT FK_3170B74BF347EFB FOREIGN KEY (produit_id) REFERENCES produit (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE ligne_reservation ADD CONSTRAINT FK_212D8962B83297E7 FOREIGN KEY (reservation_id) REFERENCES reservation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE ligne_reservation ADD CONSTRAINT FK_212D8962357C0A59 FOREIGN KEY (tarif_id) REFERENCES tarif (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE participant ADD CONSTRAINT FK_D79F6B11B83297E7 FOREIGN KEY (reservation_id) REFERENCES reservation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE participant ADD CONSTRAINT FK_D79F6B11275ED078 FOREIGN KEY (profil_id) REFERENCES profil (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE produit ADD CONSTRAINT FK_29A5EC27BCF5E72D FOREIGN KEY (categorie_id) REFERENCES categorie (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE profil ADD CONSTRAINT FK_E6D6B297FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE recette ADD CONSTRAINT FK_49BB6390F7A2C2FC FOREIGN KEY (badge_id) REFERENCES badge (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE recette_terminee ADD CONSTRAINT FK_22DF8819275ED078 FOREIGN KEY (profil_id) REFERENCES profil (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE recette_terminee ADD CONSTRAINT FK_22DF881989312FE9 FOREIGN KEY (recette_id) REFERENCES recette (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE reduction ADD CONSTRAINT FK_B1E7546898DE13AC FOREIGN KEY (partenaire_id) REFERENCES partenaire (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C849557D0729A9 FOREIGN KEY (creneau_id) REFERENCES creneau (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C849553EE62FF3 FOREIGN KEY (carte_cadeau_id) REFERENCES carte_cadeau (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE activite DROP FOREIGN KEY FK_B875551589312FE9');
        $this->addSql('ALTER TABLE activite DROP FOREIGN KEY FK_B875551598DE13AC');
        $this->addSql('ALTER TABLE activite_tarif DROP FOREIGN KEY FK_B00D49C09B0F88B1');
        $this->addSql('ALTER TABLE activite_tarif DROP FOREIGN KEY FK_B00D49C0357C0A59');
        $this->addSql('ALTER TABLE badge_obtenu DROP FOREIGN KEY FK_E87E66DE275ED078');
        $this->addSql('ALTER TABLE badge_obtenu DROP FOREIGN KEY FK_E87E66DEF7A2C2FC');
        $this->addSql('ALTER TABLE carte_cadeau DROP FOREIGN KEY FK_2BC5545196A7BB5F');
        $this->addSql('ALTER TABLE commande DROP FOREIGN KEY FK_6EEAA67DFB88E14F');
        $this->addSql('ALTER TABLE creneau DROP FOREIGN KEY FK_F9668B5F9B0F88B1');
        $this->addSql('ALTER TABLE defi DROP FOREIGN KEY FK_DCD5A35E89312FE9');
        $this->addSql('ALTER TABLE defi DROP FOREIGN KEY FK_DCD5A35EF7A2C2FC');
        $this->addSql('ALTER TABLE demande_enfant DROP FOREIGN KEY FK_76F34A4D275ED078');
        $this->addSql('ALTER TABLE demande_enfant DROP FOREIGN KEY FK_76F34A4D9B0F88B1');
        $this->addSql('ALTER TABLE etape_recette DROP FOREIGN KEY FK_12D2C04B89312FE9');
        $this->addSql('ALTER TABLE ligne_commande DROP FOREIGN KEY FK_3170B74B82EA2E54');
        $this->addSql('ALTER TABLE ligne_commande DROP FOREIGN KEY FK_3170B74BF347EFB');
        $this->addSql('ALTER TABLE ligne_reservation DROP FOREIGN KEY FK_212D8962B83297E7');
        $this->addSql('ALTER TABLE ligne_reservation DROP FOREIGN KEY FK_212D8962357C0A59');
        $this->addSql('ALTER TABLE participant DROP FOREIGN KEY FK_D79F6B11B83297E7');
        $this->addSql('ALTER TABLE participant DROP FOREIGN KEY FK_D79F6B11275ED078');
        $this->addSql('ALTER TABLE produit DROP FOREIGN KEY FK_29A5EC27BCF5E72D');
        $this->addSql('ALTER TABLE profil DROP FOREIGN KEY FK_E6D6B297FB88E14F');
        $this->addSql('ALTER TABLE recette DROP FOREIGN KEY FK_49BB6390F7A2C2FC');
        $this->addSql('ALTER TABLE recette_terminee DROP FOREIGN KEY FK_22DF8819275ED078');
        $this->addSql('ALTER TABLE recette_terminee DROP FOREIGN KEY FK_22DF881989312FE9');
        $this->addSql('ALTER TABLE reduction DROP FOREIGN KEY FK_B1E7546898DE13AC');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955FB88E14F');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C849557D0729A9');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C849553EE62FF3');
        $this->addSql('DROP TABLE activite');
        $this->addSql('DROP TABLE activite_tarif');
        $this->addSql('DROP TABLE badge');
        $this->addSql('DROP TABLE badge_obtenu');
        $this->addSql('DROP TABLE carte_cadeau');
        $this->addSql('DROP TABLE categorie');
        $this->addSql('DROP TABLE commande');
        $this->addSql('DROP TABLE creneau');
        $this->addSql('DROP TABLE defi');
        $this->addSql('DROP TABLE demande_enfant');
        $this->addSql('DROP TABLE etape_recette');
        $this->addSql('DROP TABLE ligne_commande');
        $this->addSql('DROP TABLE ligne_reservation');
        $this->addSql('DROP TABLE partenaire');
        $this->addSql('DROP TABLE participant');
        $this->addSql('DROP TABLE produit');
        $this->addSql('DROP TABLE profil');
        $this->addSql('DROP TABLE recette');
        $this->addSql('DROP TABLE recette_terminee');
        $this->addSql('DROP TABLE reduction');
        $this->addSql('DROP TABLE reservation');
        $this->addSql('DROP TABLE tarif');
        $this->addSql('DROP TABLE utilisateur');
    }
}

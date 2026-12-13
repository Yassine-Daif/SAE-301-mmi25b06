<?php

namespace App\Bibliotheque;

/**
 * Registre de la bibliothèque : chaque composant, son niveau, son univers, son statut et ses réglages.
 * Le labo (/labo/bibliotheque) affiche une fiche par entrée ; la fiche de démonstration est
 * templates/labo/bibliotheque/fiches/<code>.html.twig.
 * Statuts : « a-faire », « a-valider » (visible dans le labo), « valide » (utilisable dans le constructeur).
 */
final class Catalogue
{
    public const NIVEAUX = ['base' => 'Éléments de base', 'adultes' => 'Composants adultes', 'enfants' => 'Composants enfants', 'animations' => 'Animations', 'blocs' => 'Blocs'];

    public const STATUTS = ['a-faire' => 'À faire', 'a-valider' => 'À valider', 'valide' => 'Validé'];

    private const COMPOSANTS = [
        'b-texte' => ['nom' => 'Textes', 'niveau' => 'base', 'composant' => 'Base:Titre', 'statut' => 'a-valider',
            'role' => 'Titres h1 à h4, surtitre, chapeau, paragraphe, texte doux. Les tailles suivent l\'univers.',
            'reglages' => ['niveau' => '1 à 4 (balise)', 'taille' => 'aspect d\'un autre niveau', 'surtitre' => 'petit texte au-dessus']],
        'b-lien' => ['nom' => 'Liens', 'niveau' => 'base', 'composant' => 'Base:Lien', 'statut' => 'a-valider',
            'role' => 'Lien dans le texte, et lien fléché « Tout voir ».',
            'reglages' => ['href' => 'adresse', 'fleche' => 'ajoute la flèche qui avance au survol']],
        'b-icone' => ['nom' => 'Icônes', 'niveau' => 'base', 'composant' => 'Base:Icone', 'statut' => 'a-valider',
            'role' => 'Une seule famille d\'icônes au trait, dessinée pour Chou\'zy.',
            'reglages' => ['nom' => 'nom de l\'icône', 'titre' => 'texte lu par les lecteurs d\'écran, si l\'icône est seule']],
        'b-champ' => ['nom' => 'Champ de saisie', 'niveau' => 'base', 'composant' => 'Base:Champ', 'statut' => 'a-valider',
            'role' => 'Étiquette, saisie, aide et erreur reliées pour les lecteurs d\'écran.',
            'reglages' => ['etiquette' => 'texte', 'nom' => 'nom du champ', 'type' => 'text, email, password, number, textarea…', 'aide' => 'texte d\'aide', 'erreur' => 'message d\'erreur', 'requis' => 'sinon « (facultatif) »', 'desactive' => 'grisé']],
        'b-choix' => ['nom' => 'Cases, boutons radio, interrupteur', 'niveau' => 'base', 'composant' => 'Base:Choix', 'statut' => 'a-valider',
            'role' => 'Choix dessinés aux couleurs de la DA. Le vrai champ reste dessous (clavier et lecteurs d\'écran).',
            'reglages' => ['type' => 'checkbox, radio, interrupteur', 'etiquette' => 'texte', 'coche' => 'coché', 'desactive' => 'grisé']],
        'b-liste-deroulante' => ['nom' => 'Liste déroulante', 'niveau' => 'base', 'composant' => 'Base:Liste', 'statut' => 'a-valider',
            'role' => 'Même gabarit que le champ, avec un chevron.',
            'reglages' => ['etiquette' => 'texte', 'options' => 'valeur → libellé', 'valeur' => 'option choisie']],
        'b-message' => ['nom' => 'Messages', 'niveau' => 'base', 'composant' => 'Base:Message', 'statut' => 'a-valider',
            'role' => 'Messages après une action. Ils arrivent en glissant (concept « Notifications », vol. 1).',
            'reglages' => ['type' => 'succes, alerte, erreur, info', 'titre' => 'facultatif', 'fermable' => 'bouton pour fermer']],
        'b-fil-ariane' => ['nom' => 'Fil d\'Ariane', 'niveau' => 'base', 'composant' => 'Base:FilAriane', 'statut' => 'a-valider',
            'role' => 'Où suis-je ? Surtout dans l\'univers adultes.',
            'reglages' => ['liens' => 'liste de {texte, href} ; le dernier est la page courante']],
        'b-pagination' => ['nom' => 'Pagination', 'niveau' => 'base', 'composant' => 'Base:Pagination', 'statut' => 'a-valider',
            'role' => 'Pages précédentes et suivantes, avec ellipses au-delà de 5 pages.',
            'reglages' => ['page' => 'page courante', 'total' => 'nombre de pages', 'modele' => 'adresse avec %d']],
        'b-chargement' => ['nom' => 'Chargement', 'niveau' => 'base', 'composant' => 'Base:Chargement', 'statut' => 'a-valider',
            'role' => 'Trois choux qui sautent (concept « Chargements », vol. 1 et 3). Clignote si l\'appareil demande moins d\'animations.',
            'reglages' => ['texte' => 'lu par les lecteurs d\'écran', 'texteVisible' => 'affiche le texte', 'grand' => 'version large']],
        'b-dialogue' => ['nom' => 'Fenêtre de confirmation', 'niveau' => 'base', 'composant' => 'Base:Dialogue', 'statut' => 'a-valider',
            'role' => 'Pour confirmer une action (annuler une réservation). Se ferme avec Échap, garde le focus.',
            'reglages' => ['id' => 'identifiant à ouvrir', 'titre' => 'question', 'actions' => 'bloc des boutons']],
        'b-logo' => ['nom' => 'Logo', 'niveau' => 'base', 'composant' => 'Base:Logo', 'statut' => 'a-valider',
            'role' => 'Logo fixe. La toque animée sera une animation à part (anim-toque-vivante).',
            'reglages' => ['taille' => 'petit, normal, grand', 'nom' => 'affiche « Chou\'zy »', 'slogan' => 'affiche le slogan', 'href' => 'lien vers l\'accueil']],

        'a-bouton' => ['nom' => 'Bouton', 'niveau' => 'adultes', 'composant' => 'Adulte:Bouton', 'statut' => 'a-valider',
            'role' => 'Principal (chocolat), secondaire (crème), discret. Il se soulève au survol et s\'enfonce au clic.',
            'reglages' => ['variante' => 'principal, secondaire, discret', 'href' => 'lien ; sinon bouton', 'icone' => 'icône à droite (iconeAvant : à gauche)', 'petit' => 'taille réduite', 'plein' => 'pleine largeur', 'desactive' => 'grisé']],
        'a-pastille' => ['nom' => 'Pastille', 'niveau' => 'adultes', 'composant' => 'Adulte:Pastille', 'statut' => 'a-valider',
            'role' => 'Boutons ronds de l\'en-tête : mode confort (Aa), panier avec compteur.',
            'reglages' => ['libelle' => 'texte', 'icone' => 'icône', 'aa' => 'affiche « Aa »', 'compteur' => 'nombre', 'presse' => 'état activé', 'compacte' => 'cache le texte sur téléphone']],
        'a-etiquette' => ['nom' => 'Étiquette', 'niveau' => 'adultes', 'composant' => 'Adulte:Etiquette', 'statut' => 'a-valider',
            'role' => 'Information courte sur une carte : public, niveau, bio, sucre en moins.',
            'reglages' => ['ton' => 'neutre, accent, sucre, bio, fort', 'icone' => 'icône']],
        'a-places' => ['nom' => 'Places restantes', 'niveau' => 'adultes', 'composant' => 'Adulte:Places', 'statut' => 'a-valider',
            'role' => 'Une place = un trait. Le texte dit toujours l\'état, la couleur ne le porte jamais seule.',
            'reglages' => ['restantes' => 'places libres', 'total' => 'places en tout', 'attente' => 'liste d\'attente ouverte']],
        'a-prix' => ['nom' => 'Prix', 'niveau' => 'adultes', 'composant' => 'Adulte:Prix', 'statut' => 'a-valider',
            'role' => 'Montant, « dès », ancien prix barré, unité.',
            'reglages' => ['centimes' => 'montant en centimes', 'barre' => 'ancien prix', 'des' => 'affiche « dès »', 'unite' => 'par enfant…', 'grand' => 'grande taille']],
        'a-carte-atelier' => ['nom' => 'Carte atelier', 'niveau' => 'adultes', 'composant' => 'Adulte:CarteAtelier', 'statut' => 'a-valider',
            'role' => 'Les infos qui décident : public, durée, prochaine date, prix, places. Toute la carte est cliquable.',
            'reglages' => ['titre, href, photo' => 'obligatoires', 'public, accroche, duree, prochain' => 'textes', 'prix, prixDes' => 'prix en centimes', 'restantes, total' => 'places', 'etiquettes' => 'liste', 'titreNiveau' => 'h2, h3…']],
    ];

    /** @return array<string, array<string, mixed>> */
    public function tous(): array
    {
        $liste = [];
        foreach (self::COMPOSANTS as $code => $composant) {
            $liste[$code] = ['code' => $code] + $composant;
        }

        return $liste;
    }

    /** @return array<string, list<array<string, mixed>>> composants rangés par niveau */
    public function parNiveau(): array
    {
        $niveaux = array_fill_keys(array_keys(self::NIVEAUX), []);
        foreach ($this->tous() as $composant) {
            $niveaux[$composant['niveau']][] = $composant;
        }

        return array_filter($niveaux);
    }

    /** @return array<string, mixed>|null */
    public function trouver(string $code): ?array
    {
        return $this->tous()[$code] ?? null;
    }
}

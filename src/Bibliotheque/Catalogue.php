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

        'a-carte-produit' => ['nom' => 'Carte produit', 'niveau' => 'adultes', 'composant' => 'Adulte:CarteProduit', 'statut' => 'a-valider',
            'role' => 'Boutique : illustration sur fond crème ou photo, prix, stock bas, ajout au panier. L\'illustration penche un peu au survol.',
            'reglages' => ['nom, href, image, prix' => 'obligatoires', 'photo' => 'l\'image remplit le cadre', 'detail' => 'contenance, précision', 'stock' => '0 = épuisé, 5 ou moins = « Plus que N »', 'action' => 'bloc du bouton d\'ajout']],
        'a-carte-recette' => ['nom' => 'Carte recette', 'niveau' => 'adultes', 'composant' => 'Adulte:CarteRecette', 'statut' => 'a-valider',
            'role' => 'Plus éditoriale : grande photo, titre souligné au survol, infos pratiques. Pas de prix ni de places.',
            'reglages' => ['titre, href, photo' => 'obligatoires', 'duree, parts, niveau' => 'infos', 'sucre' => 'étiquette sur la photo']],
        'a-carte-partenaire' => ['nom' => 'Carte partenaire', 'niveau' => 'adultes', 'composant' => 'Adulte:CartePartenaire', 'statut' => 'a-valider',
            'role' => 'Portrait, métier, texte, code de réduction à copier en un clic.',
            'reglages' => ['nom, metier' => 'obligatoires', 'portrait' => 'photo', 'code, reduction' => 'code et ce qu\'il donne']],
        'a-ligne-creneau' => ['nom' => 'Ligne de créneau', 'niveau' => 'adultes', 'composant' => 'Adulte:LigneCreneau', 'statut' => 'a-valider',
            'role' => 'Pour la page Créneaux : date en pavé, atelier, heure, public, places, Réserver. Complet : bouton « Liste d\'attente ». Le bouton passe dessous sur téléphone.',
            'reglages' => ['date' => 'objet date', 'atelier, href, heure' => 'obligatoires', 'public' => 'texte', 'restantes, total' => 'places', 'reserver' => 'lien du bouton']],
        'a-etapes-reservation' => ['nom' => 'Étapes de réservation', 'niveau' => 'adultes', 'composant' => 'Adulte:Etapes', 'statut' => 'a-valider',
            'role' => 'Où on en est : étapes faites cochées, étape courante mise en avant. Sur téléphone, seuls les numéros et « Étape 2 sur 3 ».',
            'reglages' => ['etapes' => 'liste des libellés', 'courante' => 'numéro de l\'étape']],
        'a-tuile-choix' => ['nom' => 'Choix en tuiles', 'niveau' => 'adultes', 'composant' => 'Adulte:Tuiles', 'statut' => 'a-valider',
            'role' => 'Boutons radio en grandes tuiles : montant de la carte cadeau, mode d\'envoi.',
            'reglages' => ['legende, nom' => 'obligatoires', 'choix' => 'liste de {valeur, titre, detail, desactive}', 'valeur' => 'choix coché', 'min' => 'largeur minimale d\'une tuile']],
        'a-faq' => ['nom' => 'Questions fréquentes', 'niveau' => 'adultes', 'composant' => 'Adulte:Faq', 'statut' => 'a-valider',
            'role' => 'Questions repliables, sans JavaScript (<details>). Le + tourne en × à l\'ouverture.',
            'reglages' => ['questions' => 'liste de {question, reponse}', 'ouverte' => 'numéro ouvert au départ']],
        'a-entete' => ['nom' => 'En-tête', 'niveau' => 'adultes', 'composant' => 'Adulte:Entete', 'statut' => 'a-valider',
            'role' => 'Logo, navigation, Confort, Panier, Compte. Sous 1100 px, la navigation passe dans un menu repliable (Échap le ferme).',
            'reglages' => ['courante' => 'route de la page', 'panier' => 'nombre d\'articles', 'confort' => 'mode confort actif', 'connecte' => 'parent connecté']],
        'a-pied' => ['nom' => 'Pied de page', 'niveau' => 'adultes', 'composant' => 'Adulte:Pied', 'statut' => 'a-valider',
            'role' => 'Fond chocolat, quatre colonnes (marque, ateliers, Chou\'zy, infos), une seule sur téléphone.',
            'reglages' => ['aucun' => 'les liens viennent des routes']],

        'a-filtres' => ['nom' => 'Filtres', 'niveau' => 'adultes', 'composant' => 'Adulte:Filtres', 'statut' => 'a-valider',
            'role' => 'Panneau de filtres en puces (plusieurs choix par groupe). Ouvert sur bureau, replié sur téléphone, avec le nombre de filtres actifs.',
            'reglages' => ['groupes' => 'liste de {nom, legende, choix}', 'actifs' => 'valeurs cochées par groupe', 'action' => 'adresse du formulaire', 'titre' => 'texte du bouton']],
        'a-agenda-semaine' => ['nom' => 'Agenda de la semaine', 'niveau' => 'adultes', 'composant' => 'Adulte:Agenda', 'statut' => 'a-valider',
            'role' => 'Sept colonnes sur bureau, avec le jour courant marqué. Sous 900 px, seulement les jours qui ont des créneaux. Couleur du trait : enfants (doré) ou adultes (chocolat).',
            'reglages' => ['lundi' => 'date du lundi', 'creneaux' => 'liste de {date, titre, href, univers, restantes}', 'precedente, suivante' => 'liens de semaine', 'aujourdhui' => 'date du jour (pour la démo)']],
        'a-participant' => ['nom' => 'Participant', 'niveau' => 'adultes', 'composant' => 'Adulte:Participant', 'statut' => 'a-valider',
            'role' => 'Étape « Qui participe ? » : avatar, prénom, tarif. Un profil qui ne peut pas venir est grisé avec la raison.',
            'reglages' => ['prenom, nom, valeur' => 'obligatoires', 'type' => 'adulte, enfant, duo', 'info' => 'âge, allergie', 'tarif, tarifNote' => 'prix et précision', 'coche, desactive, raison' => 'état']],
        'a-recapitulatif' => ['nom' => 'Récapitulatif', 'niveau' => 'adultes', 'composant' => 'Adulte:Recapitulatif', 'statut' => 'a-valider',
            'role' => 'Façon ticket : lignes, réductions en vert, total calculé, note et bouton.',
            'reglages' => ['lignes' => 'liste de {libelle, detail, centimes} (négatif = réduction)', 'titre' => 'titre', 'note' => 'petite ligne', 'action' => 'bloc du bouton']],
        'a-tableau' => ['nom' => 'Tableau', 'niveau' => 'adultes', 'composant' => 'Adulte:Tableau', 'statut' => 'a-valider',
            'role' => 'Réservations, commandes. Sous 700 px, chaque ligne devient une carte : pas de défilement horizontal.',
            'reglages' => ['colonnes' => 'en-têtes', 'legende' => 'titre du tableau', 'nombres' => 'index des colonnes alignées à droite', 'data-titre' => 'sur chaque td, étiquette sur téléphone']],
        'a-menu-compte' => ['nom' => 'Menu du compte', 'niveau' => 'adultes', 'composant' => 'Adulte:MenuCompte', 'statut' => 'a-valider',
            'role' => 'Espace parent : colonne sur bureau, rangée qui défile sur téléphone. Pastille citron pour les demandes des enfants.',
            'reglages' => ['courante' => 'route de la page', 'demandes' => 'demandes en attente']],
        'a-profil' => ['nom' => 'Profil de la famille', 'niveau' => 'adultes', 'composant' => 'Adulte:Profil', 'statut' => 'a-valider',
            'role' => 'Avatar (photo ou initiale, couleur selon le type), prénom, infos. Variante « ajout » pour créer un profil.',
            'reglages' => ['prenom, type' => 'adulte, enfant, duo', 'detail' => 'âge', 'infos' => 'étiquettes', 'modifier' => 'lien', 'ajout, href' => 'tuile d\'ajout']],
        'a-demande-enfant' => ['nom' => 'Demande d\'un enfant', 'niveau' => 'adultes', 'composant' => 'Adulte:DemandeEnfant', 'statut' => 'a-valider',
            'role' => '« Léna aimerait faire… », avec son petit mot dans une bulle citron, et les boutons du parent.',
            'reglages' => ['prenom, atelier' => 'obligatoires', 'quand' => 'il y a…', 'mot' => 'message de l\'enfant', 'actions' => 'bloc des boutons']],
        'a-carte-cadeau' => ['nom' => 'Carte cadeau', 'niveau' => 'adultes', 'composant' => 'Adulte:CarteCadeau', 'statut' => 'a-valider',
            'role' => 'Visuel au format carte bancaire, un peu incliné, qui se redresse au survol. Le texte suit la taille de la carte.',
            'reglages' => ['centimes' => 'montant', 'pour, de' => 'noms', 'code' => 'code de la carte', 'ton' => 'chocolat, creme']],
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

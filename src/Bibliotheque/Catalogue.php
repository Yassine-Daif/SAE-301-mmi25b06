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
    public const NIVEAUX = ['base' => 'Éléments de base', 'adultes' => 'Composants adultes', 'enfants' => 'Composants enfants', 'blocs' => 'Blocs'];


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
        'e-bouton' => ['nom' => 'Gros bouton', 'niveau' => 'enfants', 'composant' => 'Enfant:Bouton', 'statut' => 'a-valider',
            'role' => 'Cible de 64 px, ombre franche, il penche au survol et s\'écrase au clic. Plus le bouton rond « Écouter » (synthèse vocale).',
            'reglages' => ['ton' => 'dore, clair, citron', 'href' => 'lien ; sinon bouton', 'icone' => 'icône à droite', 'plein' => 'pleine largeur', 'desactive' => 'grisé', 'Enfant:Ecouter texte' => 'texte lu à voix haute']],
        'e-onglet' => ['nom' => 'Onglets', 'niveau' => 'enfants', 'composant' => 'Enfant:Onglets', 'statut' => 'a-valider',
            'role' => 'Gros onglets de navigation ; l\'onglet actif est doré avec une ombre.',
            'reglages' => ['onglets' => 'liste de {texte, href, icone, courant}', 'etiquette' => 'nom de la navigation']],
        'e-bulle' => ['nom' => 'Bulle de la mascotte', 'niveau' => 'enfants', 'composant' => 'Enfant:Bulle', 'statut' => 'a-valider',
            'role' => 'La mascotte flotte et parle. La bulle arrive en rebondissant.',
            'reglages' => ['droite' => 'mascotte à droite', 'mascotte' => 'false pour la cacher']],
        'e-etoiles' => ['nom' => 'Étoiles', 'niveau' => 'enfants', 'composant' => 'Enfant:Etoiles', 'statut' => 'a-valider',
            'role' => 'Difficulté ou score. Pleines en citron, vides en pointillé. Version animée pour la page Bravo.',
            'reglages' => ['note, sur' => 'nombre d\'étoiles', 'libelle' => 'texte lu', 'anime' => 'les étoiles arrivent une à une', 'grand' => 'grande taille']],
        'e-cadre-photo' => ['nom' => 'Cadre tartelette', 'niveau' => 'enfants', 'composant' => 'Enfant:CadrePhoto', 'statut' => 'a-valider',
            'role' => 'Concept « Cadre tartelette » (vol. 3) : bord doré semé de perles, posé de travers, se redresse au survol.',
            'reglages' => ['image' => 'photo', 'legende' => 'étiquette en bas', 'sens' => 'gauche, droite', 'ton' => 'dore, citron', 'ratio' => '4 / 3 par défaut']],
        'e-carte-recette' => ['nom' => 'Carte recette enfant', 'niveau' => 'enfants', 'composant' => 'Enfant:CarteRecette', 'statut' => 'a-valider',
            'role' => 'Photo dans un cadre tartelette, titre, étoiles de difficulté, durée, pastille « À deux ».',
            'reglages' => ['titre, href, photo' => 'obligatoires', 'difficulte' => '1 à 3', 'duree' => 'texte', 'duo' => 'recette à faire avec un grand']],
        'e-tuile' => ['nom' => 'Tuile de rubrique', 'niveau' => 'enfants', 'composant' => 'Enfant:Tuile', 'statut' => 'a-valider',
            'role' => 'Grande tuile vers une rubrique. L\'illustration saute au survol, la tuile penche.',
            'reglages' => ['href, titre' => 'obligatoires', 'image' => 'illustration', 'sousTitre' => 'texte', 'ton' => 'clair, dore, citron, pate', 'pastille' => 'Nouveau…']],
        'e-ingredients' => ['nom' => 'Liste d\'ingrédients', 'niveau' => 'enfants', 'composant' => 'Enfant:Ingredients', 'statut' => 'a-valider',
            'role' => 'Concept « Liste de courses » (vol. 1) : grandes cases de 48 px. Le bouton dit ce qui manque et ne s\'active que quand tout est prêt.',
            'reglages' => ['ingredients' => 'liste de {quantite, nom}', 'suite' => 'page suivante', 'titre' => 'titre']],
        'e-jauge-etapes' => ['nom' => 'Jauge des étapes', 'niveau' => 'enfants', 'composant' => 'Enfant:JaugeEtapes', 'statut' => 'a-valider',
            'role' => 'Une pastille par étape : faites en doré, la courante en citron qui sautille.',
            'reglages' => ['courante' => 'numéro', 'total' => 'nombre d\'étapes']],
        'e-etape' => ['nom' => 'Étape de recette', 'niveau' => 'enfants', 'composant' => 'Enfant:Etape', 'statut' => 'a-valider',
            'role' => 'Une consigne en très grand, numéro, bouton Écouter, alerte « aide d\'un grand », photo.',
            'reglages' => ['numero, consigne' => 'obligatoires', 'image' => 'photo', 'adulte' => 'consigne pour un grand', 'navigation' => 'bloc des boutons']],
        'e-minuteur' => ['nom' => 'Minuteur donut', 'niveau' => 'enfants', 'composant' => 'Enfant:Minuteur', 'statut' => 'a-valider',
            'role' => 'Concept « Minuteur donut » (vol. 1) : le donut se vide, le temps au centre. À la fin : le donut danse et « C\'est l\'heure ! » est annoncé.',
            'reglages' => ['secondes' => 'durée', 'consigne' => 'texte sous le minuteur']],
        'e-medaillon-badge' => ['nom' => 'Médaille de badge', 'niveau' => 'enfants', 'composant' => 'Enfant:Badge', 'statut' => 'a-valider',
            'role' => 'Badge gagné : médaille dorée avec un reflet au survol. Badge caché : « ? » en pointillé avec un indice.',
            'reglages' => ['nom, image, date' => 'badge gagné', 'cache, indice' => 'badge à gagner', 'nouveau' => 'arrive en tournant']],
        'e-carte-defi' => ['nom' => 'Carte défi', 'niveau' => 'enfants', 'composant' => 'Enfant:CarteDefi', 'statut' => 'a-valider',
            'role' => 'Défi de la semaine : bandeau citron, consigne, récompense, jours restants. Version « réussi ».',
            'reglages' => ['titre, consigne' => 'obligatoires', 'image' => 'illustration qui se balance', 'recompense' => 'texte', 'jours' => 'jours restants', 'reussi' => 'défi fait', 'action' => 'bloc du bouton']],
        'e-choix-fouet' => ['nom' => 'Choix du mode', 'niveau' => 'enfants', 'composant' => 'Enfant:ChoixFouet', 'statut' => 'a-valider',
            'role' => '« On cuisine à deux » ou « Je me débrouille ». Deux grandes portes, le fouet tourne au survol.',
            'reglages' => ['nom' => 'nom du champ (mode)']],
        'e-profil' => ['nom' => 'Choix du profil', 'niveau' => 'enfants', 'composant' => 'Enfant:Profils', 'statut' => 'a-valider',
            'role' => '« Qui es-tu, petit chef ? » : gros avatars ronds qui sautent au survol.',
            'reglages' => ['profils' => 'liste de {id, prenom, age, image}', 'nom' => 'nom du champ']],
        'e-code-parent' => ['nom' => 'Code parent', 'niveau' => 'enfants', 'composant' => 'Enfant:CodeParent', 'statut' => 'a-valider',
            'role' => 'Clavier à gros chiffres pour sortir de la zone enfants. Les 4 pastilles se remplissent ; un mauvais code les fait trembler.',
            'reglages' => ['action' => 'adresse du formulaire', 'erreur' => 'message', 'envoyer' => 'false pour la démo']],
        'e-entete' => ['nom' => 'En-tête enfants', 'niveau' => 'enfants', 'composant' => 'Enfant:Entete', 'statut' => 'a-valider',
            'role' => '« Salut Léna ! » avec la mascotte, gros onglets, « À deux / Tout seul », étoiles gagnées, accès Parents. Sous 1200 px, les onglets passent sur une ligne qui défile.',
            'reglages' => ['prenom' => 'prénom', 'courante' => 'route de la page', 'mode' => 'duo, apprenti', 'etoiles' => 'nombre d\'étoiles']],
        'bloc-a-heros' => ['nom' => 'Héros', 'niveau' => 'blocs', 'composant' => 'Bloc:Adulte:Heros', 'statut' => 'a-valider',
            'role' => 'Haut de page adultes : surtitre, grand titre (avec ou sans « titre sur fond »), texte, deux boutons, chiffres clés, photo.',
            'reglages' => ['titre, surtitre, texte' => 'textes', 'boutons' => 'liste de {texte, href}', 'chiffres' => 'liste de {valeur, libelle}', 'photo' => 'image', 'fond' => 'creme ou pate', 'titreFond' => 'titre animé']],
        'bloc-a-prochains-cours' => ['nom' => 'Prochains cours', 'niveau' => 'blocs', 'composant' => 'Bloc:Adulte:ProchainsCours', 'statut' => 'a-valider',
            'role' => 'Les prochains créneaux ouverts en cartes atelier (données réelles), avec un lien vers le calendrier.',
            'reglages' => ['titre, surtitre' => 'textes', 'nombre' => '3 par défaut', 'fond' => 'creme ou pate']],
        'bloc-a-trois-points' => ['nom' => 'Trois points', 'niveau' => 'blocs', 'composant' => 'Bloc:Adulte:TroisPoints', 'statut' => 'a-valider',
            'role' => 'Trois promesses numérotées (« Moins de sucre, sans perdre le goût »).',
            'reglages' => ['titre, surtitre' => 'textes', 'points' => 'liste de {titre, texte}', 'fond' => 'creme ou pate']],
        'bloc-a-bandeau-photo' => ['nom' => 'Bandeau photo', 'niveau' => 'blocs', 'composant' => 'Bloc:Adulte:BandeauPhoto', 'statut' => 'a-valider',
            'role' => 'Photo d\'un côté, texte et bouton de l\'autre. Peut porter la photo à tentacule.',
            'reglages' => ['photo, titre, texte' => 'contenu', 'bouton' => '{texte, href}', 'inverse' => 'photo à droite', 'tentacule' => 'photo à tentacule']],
        'bloc-a-bandeau-chocolat' => ['nom' => 'Bandeau chocolat', 'niveau' => 'blocs', 'composant' => 'Bloc:Adulte:BandeauChocolat', 'statut' => 'a-valider',
            'role' => 'Section chocolat pour un appel fort (Offrir) : texte, bouton, carte cadeau ou photo ronde.',
            'reglages' => ['titre, texte' => 'textes', 'bouton' => '{texte, href}', 'cadeau, montant' => 'carte cadeau', 'photo' => 'sinon, photo ronde']],
        'bloc-a-grille' => ['nom' => 'Grille de cartes', 'niveau' => 'blocs', 'composant' => 'Bloc:Adulte:Grille', 'statut' => 'a-valider',
            'role' => 'Grille de cartes en données réelles : ateliers, ateliers adultes, recettes ou produits.',
            'reglages' => ['titre' => 'texte', 'source' => 'ateliers, ateliers_adultes, recettes, produits', 'nombre' => '6 par défaut']],
        'bloc-a-texte' => ['nom' => 'Texte long', 'niveau' => 'blocs', 'composant' => 'Bloc:Adulte:Texte', 'statut' => 'a-valider',
            'role' => 'Texte long en colonne de lecture (qui sommes-nous, pages légales). Le HTML saisi est filtré : titres, paragraphes, listes, liens, gras, italique.',
            'reglages' => ['titre' => 'titre de page', 'html' => 'texte mis en forme']],
        'bloc-a-contact' => ['nom' => 'Contact', 'niveau' => 'blocs', 'composant' => 'Bloc:Adulte:Contact', 'statut' => 'a-valider',
            'role' => 'Adresse, téléphone et e-mail cliquables, horaires, accès, en cartes.',
            'reglages' => ['adresse, telephone, email, horaires, acces' => 'chaque carte s\'affiche si remplie']],
        'bloc-a-faq' => ['nom' => 'Questions fréquentes', 'niveau' => 'blocs', 'composant' => 'Bloc:Adulte:Faq', 'statut' => 'a-valider',
            'role' => 'Section FAQ ; le réglage tentacule prend l\'animation FAQ à tentacule.',
            'reglages' => ['questions' => 'liste de {question, reponse}', 'tentacule' => 'version animée']],
        'bloc-a-portes' => ['nom' => 'Les deux portes', 'niveau' => 'blocs', 'composant' => 'Bloc:Adulte:Portes', 'statut' => 'a-valider',
            'role' => 'Accueil commun : la porte enfants dans le style enfants, la porte adultes dans le style adultes.',
            'reglages' => ['titreEnfants, texteEnfants, titreAdultes, texteAdultes' => 'textes']],
        'bloc-e-accueil' => ['nom' => 'Accueil petit chef', 'niveau' => 'blocs', 'composant' => 'Bloc:Enfant:Accueil', 'statut' => 'a-valider',
            'role' => 'La toque vivante, « Salut, petit chef ! » en lettres de pâte, une bulle et un bouton.',
            'reglages' => ['titre, texte' => 'textes', 'bouton' => '{texte, href}']],
        'bloc-e-carte-etoiles' => ['nom' => 'Carte d\'étoiles', 'niveau' => 'blocs', 'composant' => 'Bloc:Enfant:CarteEtoiles', 'statut' => 'a-valider',
            'role' => 'Une case par recette ; les étoiles gagnées mènent au diplôme de petit chef.',
            'reglages' => ['gagnees, objectif' => 'nombres']],
        'bloc-e-choisis-dessert' => ['nom' => 'Choisis ton dessert', 'niveau' => 'blocs', 'composant' => 'Bloc:Enfant:ChoisisDessert', 'statut' => 'a-valider',
            'role' => 'Trois recettes enfants (données réelles) en cartes enfants.',
            'reglages' => ['titre' => 'texte', 'nombre' => '3 par défaut']],
        'bloc-e-tuiles' => ['nom' => 'Tuiles', 'niveau' => 'blocs', 'composant' => 'Bloc:Enfant:Tuiles', 'statut' => 'a-valider',
            'role' => 'Quatre grandes tuiles : défi, jeux, badges, ateliers.',
            'reglages' => ['titre' => 'texte']],
        'bloc-e-montre-parents' => ['nom' => 'Montre à tes parents', 'niveau' => 'blocs', 'composant' => 'Bloc:Enfant:MontreParents', 'statut' => 'a-valider',
            'role' => 'Pont vers les parents : l\'enfant ne réserve pas, il montre l\'atelier.',
            'reglages' => ['titre, texte' => 'textes']],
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

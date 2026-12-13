<?php

namespace App\Bibliotheque;

/**
 * Les pages vitrines du site refaites avec le constructeur, et la route qu'elles remplacent une fois publiées.
 * Les textes reprennent ceux des anciens gabarits (templates/accueil, templates/pages).
 * La commande app:pages-du-site les crée en brouillon ; l'équipe les publie dans le constructeur.
 */
final class PagesDuSite
{
    /** Route du site => adresse de la page construite qui la remplace quand elle est publiée. */
    public const ROUTES = [
        'app_accueil' => 'accueil',
        'app_entre_grands' => 'entre-grands',
        'app_qui_sommes_nous' => 'qui-sommes-nous',
        'app_contact' => 'contact',
        'app_accessibilite' => 'accessibilite',
        'app_mentions_legales' => 'mentions-legales',
        'app_confidentialite' => 'confidentialite',
    ];

    private const CONTACT = [
        'titre' => 'Nous trouver',
        'adresse' => "12 rue de la Pâtisserie\n10000 Troyes",
        'telephone' => '03 25 00 00 00',
        'horaires' => "Du mardi au samedi\nde 10 h à 18 h",
        'acces' => "Atelier de plain-pied, plans de travail réglables en hauteur.\nParking à 100 m. Bus : arrêt Hôtel de ville.",
    ];

    /** @return array<string, array{titre: string, univers: string, blocs: list<array{code: string, reglages: array<string, mixed>}>}> */
    public static function pages(): array
    {
        return [
            'accueil' => ['titre' => 'Atelier de pâtisserie healthy à Troyes', 'univers' => 'adultes', 'blocs' => [
                ['code' => 'bloc-a-heros', 'reglages' => [
                    'surtitre' => 'Atelier de pâtisserie healthy · Troyes',
                    'titre' => 'Qui cuisine aujourd\'hui ?',
                    'texte' => 'Des goûters et des desserts moins sucrés, aussi bons, qu\'on refait à la maison. En atelier, en famille ou entre grands.',
                    'boutons' => "Réserver un atelier | /ateliers\nVoir les recettes | /recettes",
                    'chiffres' => "8 | places par atelier\nDès 4 ans | en duo avec un parent\n−30 % | de sucre en moyenne",
                    'photo' => 'images/cz/ph-gateau-fruits.jpg', 'titreFond' => true, 'fond' => 'creme',
                ]],
                ['code' => 'bloc-a-portes', 'reglages' => [
                    'titreEnfants' => 'Cuisiner et gagner des étoiles',
                    'texteEnfants' => 'Des recettes en images, des défis, des jeux. Seul ou avec un grand.',
                    'titreAdultes' => 'Entre grands',
                    'texteAdultes' => 'Des cours de 3 heures pour maîtriser les classiques avec moins de sucre : éclairs, tartes, entremets.',
                ]],
                ['code' => 'bloc-a-trois-points', 'reglages' => [
                    'surtitre' => 'Comment ça marche', 'titre' => 'Trois étapes, zéro stress', 'fond' => 'pate',
                    'points' => "Je choisis un atelier | Seul, en duo avec un parent ou entre grands. On réserve en deux minutes.\nOn cuisine ensemble | Un pâtissier montre chaque geste. Tout le monde met les mains dans la pâte.\nJe refais à la maison | Je repars avec mon dessert et la fiche recette pour le refaire chez moi.",
                ]],
                ['code' => 'bloc-a-prochains-cours', 'reglages' => ['surtitre' => 'Calendrier', 'titre' => 'Les prochains ateliers', 'nombre' => 3]],
                ['code' => 'bloc-a-bandeau-photo', 'reglages' => [
                    'surtitre' => 'Mes étoiles', 'titre' => 'Une étoile à chaque atelier',
                    'texte' => 'Les apprentis remplissent leur carte d\'étoiles. À quatre étoiles, ils reçoivent leur diplôme de petit chef et une recette secrète.',
                    'boutonTexte' => 'Voir la zone enfants', 'boutonLien' => '/enfants', 'photo' => 'images/cz/ph-enfant-toque.jpg', 'tentacule' => true, 'fond' => 'creme',
                ]],
                ['code' => 'bloc-a-bandeau-chocolat', 'reglages' => [
                    'surtitre' => 'Offrir', 'titre' => 'Offrez un moment gourmand',
                    'texte' => 'La carte cadeau est valable un an, sur tous les cours adultes et les ateliers enfants.',
                    'boutonTexte' => 'Offrir une carte cadeau', 'boutonLien' => '/offrir', 'cadeau' => true,
                ]],
            ]],
            'entre-grands' => ['titre' => 'Cours de pâtisserie pour adultes', 'univers' => 'adultes', 'blocs' => [
                ['code' => 'bloc-a-heros', 'reglages' => [
                    'surtitre' => 'Cours adultes · Troyes',
                    'titre' => 'Les classiques de la pâtisserie, avec moins de sucre',
                    'texte' => 'Éclairs, tartes, entremets. En trois heures, vous apprenez le bon geste et vous repartez avec la recette pour la refaire chez vous.',
                    'boutons' => "Voir le calendrier | /creneaux?public=adulte\nOffrir un cours | /offrir",
                    'chiffres' => "3 h | par cours\n8 | personnes au plus\nFiche | recette à emporter",
                    'photo' => 'images/cz/ph-eclairs.jpg', 'titreFond' => true, 'fond' => 'creme',
                ]],
                ['code' => 'bloc-a-prochains-cours', 'reglages' => ['surtitre' => 'Ce mois-ci', 'titre' => 'Les prochains cours', 'nombre' => 3, 'adultes' => true]],
                ['code' => 'bloc-a-trois-points', 'reglages' => [
                    'surtitre' => 'Notre façon de faire', 'titre' => 'Moins de sucre, sans perdre le goût', 'fond' => 'pate',
                    'points' => "Le sucre juste | On retire le sucre qui ne sert à rien et on garde celui qui tient la texture.\nLes fruits de saison | Leur goût sucré naturel remplace une partie du sucre ajouté.\nUne recette à refaire | Chaque cours finit avec une fiche simple, pensée pour votre cuisine.",
                ]],
                ['code' => 'bloc-a-bandeau-photo', 'reglages' => [
                    'surtitre' => 'Pour vos enfants', 'titre' => 'Ils cuisinent aussi',
                    'texte' => 'Les apprentis de 6 à 11 ans cuisinent seuls avec un pâtissier. En duo, dès 4 ans, vous cuisinez ensemble.',
                    'boutonTexte' => 'Voir l\'espace enfants', 'boutonLien' => '/enfants', 'photo' => 'images/cz/ph-fondant-framboise.jpg', 'inverse' => true,
                ]],
                ['code' => 'bloc-a-grille', 'reglages' => ['titre' => 'Tous les cours adultes', 'source' => 'ateliers_adultes', 'nombre' => 6, 'fond' => 'creme']],
                ['code' => 'bloc-a-bandeau-chocolat', 'reglages' => [
                    'surtitre' => 'Offrir', 'titre' => 'Offrez un cours de pâtisserie',
                    'texte' => 'La carte cadeau est valable un an, sur tous les cours adultes et les ateliers enfants. Elle arrive par e-mail, prête à imprimer.',
                    'boutonTexte' => 'Offrir une carte cadeau', 'boutonLien' => '/offrir', 'cadeau' => true,
                ]],
            ]],
            'qui-sommes-nous' => ['titre' => 'Qui sommes-nous ?', 'univers' => 'adultes', 'blocs' => [
                ['code' => 'bloc-a-bandeau-photo', 'reglages' => [
                    'surtitre' => 'Qui sommes-nous ?', 'titre' => 'Bake it healthy & easy',
                    'texte' => 'Chou\'zy est un atelier de pâtisserie à Troyes. On y apprend à faire des goûters et des desserts moins sucrés, aussi bons, qu\'on refait ensuite à la maison. Notre mascotte, un petit poulpe pâtissier, a huit bras : assez pour tenir le fouet, la cuillère et la main des plus petits.',
                    'boutonTexte' => 'Voir les ateliers', 'boutonLien' => '/ateliers', 'photo' => 'images/cz/ph-famille.jpg', 'tentacule' => true, 'fond' => 'creme',
                ]],
                ['code' => 'bloc-a-trois-points', 'reglages' => [
                    'titre' => 'Ce qui nous tient à cœur', 'fond' => 'pate',
                    'points' => "Moins de sucre | On garde le sucre qui sert la texture, on remplace le reste par des fruits de saison.\nTout le monde cuisine | Enfants dès 4 ans en duo, apprentis de 6 à 11 ans, familles, adultes et grands-parents en mode confort.\nBio et local | Farines, œufs et fruits viennent de producteurs de l'Aube quand c'est possible.",
                ]],
                ['code' => 'bloc-a-contact', 'reglages' => ['titre' => 'Venez cuisiner avec nous'] + self::CONTACT],
            ]],
            'contact' => ['titre' => 'Contact et accès', 'univers' => 'adultes', 'blocs' => [
                ['code' => 'bloc-a-texte', 'reglages' => ['titre' => 'Contact et accès', 'html' => '<p>Une question sur un atelier, une réservation ou un anniversaire ? Appelez-nous ou passez à l\'atelier.</p><p>Pour annuler ou reporter une réservation, passez par <a href="/compte/reservations">vos réservations</a> : c\'est immédiat. Le <a href="/confort">mode confort</a> agrandit le site.</p>']],
                ['code' => 'bloc-a-contact', 'reglages' => self::CONTACT + ['fond' => 'creme']],
                ['code' => 'bloc-a-faq', 'reglages' => ['tentacule' => true, 'questions' => "Peut-on réserver par téléphone ? | Oui, du mardi au samedi de 10 h à 18 h au 03 25 00 00 00.\nComment annuler ou reporter ? | Depuis vos réservations, dans votre compte : c'est immédiat.\nL'atelier est-il accessible ? | Oui, il est de plain-pied et les plans de travail se règlent en hauteur."]],
            ]],
            'accessibilite' => ['titre' => 'Accessibilité', 'univers' => 'adultes', 'blocs' => [
                ['code' => 'bloc-a-texte', 'reglages' => ['titre' => 'Accessibilité', 'html' => '<p>Chou\'zy accueille les enfants dès 4 ans et les grands-parents. Le site doit donc être facile à lire et à utiliser pour tout le monde.</p><h2>Ce que le site propose</h2><ul><li><strong>Mode confort</strong> : le bouton Aa en haut de chaque page agrandit les textes et les boutons. Les <a href="/confort">réglages d\'affichage</a> permettent de choisir la taille (jusqu\'à 200 %) et un contraste renforcé.</li><li><strong>Clavier</strong> : toutes les pages se parcourent avec la touche Tab.</li><li><strong>Animations</strong> : si votre appareil demande moins d\'animations, le site les arrête.</li><li><strong>Zone enfants</strong> : les étapes des recettes peuvent être lues à voix haute (bouton « Écouter »).</li></ul><h2>État de conformité</h2><p>Le site n\'a pas encore été audité selon le RGAA. Cet audit est prévu avant la mise en ligne.</p><h2>Signaler un problème</h2><p>Si une page vous pose problème, appelez-nous au <a href="tel:+33325000000">03 25 00 00 00</a> : nous vous aiderons à réserver et nous corrigerons la page.</p>']],
            ]],
            'mentions-legales' => ['titre' => 'Mentions légales', 'univers' => 'adultes', 'blocs' => [
                ['code' => 'bloc-a-texte', 'reglages' => ['titre' => 'Mentions légales', 'html' => '<h2>Éditeur du site</h2><p>Chou\'zy, atelier de pâtisserie<br>12 rue de la Pâtisserie, 10000 Troyes<br>Téléphone : 03 25 00 00 00<br>Forme juridique et SIRET : <strong>à compléter</strong><br>Directeur de la publication : <strong>à compléter</strong></p><h2>Hébergeur</h2><p><strong>Nom, adresse et téléphone de l\'hébergeur, à compléter avant la mise en ligne.</strong></p><h2>Projet universitaire</h2><p>Ce site a été réalisé dans le cadre de la SAE 301 du BUT MMI de l\'IUT de Troyes.</p><h2>Propriété intellectuelle</h2><p>Les textes, le logo, la mascotte et les illustrations appartiennent à Chou\'zy. Les polices Baloo 2, DM Sans et Sniglet sont sous licence SIL Open Font License.</p><h2>Données personnelles</h2><p>Voir la page <a href="/confidentialite">Confidentialité</a>.</p>']],
            ]],
            'confidentialite' => ['titre' => 'Confidentialité', 'univers' => 'adultes', 'blocs' => [
                ['code' => 'bloc-a-texte', 'reglages' => ['titre' => 'Confidentialité', 'html' => '<p>Nous enregistrons seulement ce qui sert à réserver un atelier, à retirer une commande et à garder les étoiles des enfants.</p><h2>Ce que nous enregistrons</h2><ul><li><strong>Le compte famille</strong> : nom, e-mail, téléphone, mot de passe (chiffré) et code parent (chiffré).</li><li><strong>Les profils des enfants</strong> : prénom, date de naissance et badges gagnés. La date de naissance sert à proposer les bons ateliers ; le site ne la demande jamais à l\'enfant.</li><li><strong>Les réservations, commandes et cartes cadeaux</strong>.</li></ul><p>Sans compte, la zone enfants ne garde rien : le choix « à deux » ou « tout seul » reste dans la session du navigateur et disparaît à sa fermeture.</p><h2>Cookies</h2><p>Le site utilise seulement des cookies nécessaires : la session (connexion, panier, zone enfants) et vos réglages d\'affichage. Il n\'y a ni publicité ni mesure d\'audience, donc pas de bandeau de consentement.</p><h2>Durée de conservation</h2><p>Les données du compte sont gardées tant que le compte est actif, puis supprimées 3 ans (<strong>à confirmer</strong>) après la dernière activité. Les factures sont gardées 10 ans (obligation comptable).</p><h2>Vos droits</h2><p>Vous pouvez consulter et modifier vos informations dans <a href="/compte/informations">votre espace</a>, et supprimer le profil d\'un enfant à tout moment. Pour toute autre demande (accès, effacement, portabilité), appelez le 03 25 00 00 00. Vous pouvez aussi saisir la CNIL (cnil.fr).</p>']],
            ]],
        ];
    }
}

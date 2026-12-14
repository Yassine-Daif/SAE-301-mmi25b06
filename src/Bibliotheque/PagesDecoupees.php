<?php

namespace App\Bibliotheque;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Les pages fixes du site, découpées en blocs du constructeur. Les textes sont repris tels quels de leurs gabarits
 * (templates/pages/…, accueil/index.html.twig). Quand l'équipe ouvre une de ces pages dans le constructeur pour
 * la première fois, son brouillon part de cet arbre : chaque titre, texte, bouton ou bloc se modifie un par un.
 * Une page qui calcule son contenu (catalogue, créneaux, panier…) n'est pas ici : elle garde un nœud « contenu ».
 */
final class PagesDecoupees
{
    private int $suivant = 0;

    public function __construct(private readonly UrlGeneratorInterface $urls)
    {
    }

    /** @return list<array<string, mixed>>|null l'arbre de la page, ou null si elle n'a pas de version découpée */
    public function arbre(string $route): ?array
    {
        $this->suivant = 0;

        return match ($route) {
            'app_accueil' => $this->accueil(),
            'app_entre_grands' => $this->entreGrands(),
            'app_qui_sommes_nous' => $this->quiSommesNous(),
            'app_contact' => $this->contact(),
            'app_faq' => $this->faq(),
            'app_accessibilite' => $this->accessibilite(),
            'app_mentions_legales' => $this->mentionsLegales(),
            'app_confidentialite' => $this->confidentialite(),
            default => null,
        };
    }

    private function accueil(): array
    {
        return [
            $this->n('bloc-vague', ['haut' => 'fond', 'bas' => 'burly']),
            $this->n('bloc-a-portes', ['surtitre' => 'Bake it healthy & easy · Atelier de pâtisserie healthy à Troyes', 'titre' => 'Qui cuisine aujourd\'hui ?', 'fond' => 'burly']),
            $this->n('bloc-vague', ['haut' => 'burly', 'bas' => 'fond']),
            $this->n('bloc-a-trois-points', ['surtitre' => 'Comment ça marche', 'titre' => 'Trois étapes, zéro stress', 'fond' => '', 'points' => implode("\n", [
                'Je choisis un atelier | Seul, en duo avec un parent ou entre grands. On réserve en deux minutes.',
                'On cuisine ensemble | Un coach pâtissier montre chaque geste. Tout le monde met les mains dans la pâte.',
                'Je refais à la maison | Je repars avec mon dessert et la fiche recette pour le refaire chez moi.',
            ])]),
            $this->n('bloc-vague', ['haut' => 'fond', 'bas' => 'creme']),
            $this->n('bloc-a-prochains-cours', ['surtitre' => 'Réserver', 'titre' => 'Les prochains créneaux', 'nombre' => 3, 'lignes' => true, 'fond' => 'creme-claire']),
        ];
    }

    private function entreGrands(): array
    {
        return [
            $this->n('bloc-heros-lilian', [
                'surtitre' => 'Atelier de pâtisserie healthy · Troyes',
                'titre' => 'Moins de sucre, autant de plaisir.',
                'texte' => 'Des ateliers de pâtisserie healthy et bio pour les enfants, les familles et les adultes, à Troyes.',
                'boutons' => implode("\n", ['Réserver un atelier | '.$this->url('app_ateliers'), 'Offrir un atelier | '.$this->url('app_offrir'), 'Zone enfants | '.$this->url('app_enfants')]),
                'phrases' => implode("\n", ['Moins sucré, aussi bon !', 'Bio et local !', 'On réserve ?', 'Bake it healthy & easy !']),
            ]),
            $this->n('bloc-a-formats', ['surtitre' => 'Nos formats', 'titre' => 'Trois façons de cuisiner', 'fond' => '']),
            $this->n('bloc-vague', ['haut' => 'fond', 'bas' => 'creme']),
            $this->n('bloc-a-prochains-cours', ['surtitre' => 'Réserver', 'titre' => 'Les prochains créneaux', 'nombre' => 4, 'lignes' => true, 'fond' => 'creme-claire']),
            $this->n('bloc-vague', ['haut' => 'creme', 'bas' => 'chocolat']),
            $this->n('bloc-a-bandeau-chocolat', [
                'surtitre' => 'Offrir',
                'titre' => 'Offrez un atelier de pâtisserie',
                'texte' => 'La carte cadeau est valable un an, sur tous les ateliers enfants et les cours adultes. La personne choisit elle-même son créneau.',
                'boutonTexte' => 'Offrir une carte cadeau',
                'boutonLien' => $this->url('app_offrir'),
                'cadeau' => true,
                'photo' => '',
            ]),
            $this->n('bloc-vague', ['haut' => 'chocolat', 'bas' => 'fond']),
        ];
    }

    private function quiSommesNous(): array
    {
        return [
            $this->n('colonnes', ['nombre' => '2', 'centrer' => true], [
                $this->n('groupe', ['marge' => 'aucun'], [
                    $this->titre('Qui sommes-nous ?', 'surtitre'),
                    $this->n('titre', ['texte' => 'Bake it healthy & easy', 'niveau' => 'h1', 'pate' => true]),
                    $this->texte('<p>Chou\'zy est un atelier de pâtisserie à Troyes. On y apprend à faire des goûters et des desserts moins sucrés, aussi bons, qu\'on refait ensuite à la maison.</p><p>Notre mascotte, un petit poulpe pâtissier, a huit bras : assez pour tenir le fouet, la cuillère et la main des plus petits.</p>'),
                ]),
                $this->n('image', ['image' => 'images/cz/ph-famille.jpg', 'alt' => 'Une famille cuisine ensemble autour d\'un plan de travail', 'legende' => '', 'largeur' => 'contenu', 'forme' => 'tartelette']),
            ]),
            $this->n('groupe', ['marge' => 'moyen'], [
                $this->titre('Ce qui nous tient à cœur'),
                $this->n('colonnes', ['nombre' => '3'], [
                    $this->carte('Moins de sucre', '<p>On garde le sucre qui sert la texture, on remplace le reste par des fruits de saison.</p>', 'etape'),
                    $this->carte('Tout le monde cuisine', '<p>Enfants dès 4 ans en duo, apprentis de 6 à 11 ans, familles, adultes et grands-parents en mode confort.</p>', 'etape'),
                    $this->carte('Bio et local', '<p>Farines, œufs et fruits viennent de producteurs de l\'Aube quand c\'est possible.</p>', 'etape'),
                ]),
            ]),
            $this->n('groupe', ['fond' => 'creme', 'marge' => 'moyen'], [
                $this->titre('Venez cuisiner avec nous', 'h2', 'centre'),
                $this->n('paragraphe', ['texte' => '12 rue de la Pâtisserie, 10000 Troyes.', 'alignement' => 'centre']),
                $this->n('colonnes', ['nombre' => '2', 'centrer' => true], [
                    $this->n('bouton', ['texte' => 'Voir les ateliers', 'lien' => $this->url('app_ateliers'), 'variante' => 'principal', 'alignement' => 'centre']),
                    $this->n('bouton', ['texte' => 'Nous contacter', 'lien' => $this->url('app_contact'), 'variante' => 'secondaire', 'alignement' => 'centre']),
                ]),
            ]),
        ];
    }

    private function contact(): array
    {
        return [
            $this->titre('Contact et accès', 'h1'),
            $this->n('paragraphe', ['texte' => 'Une question sur un atelier, une réservation ou un anniversaire ? Appelez-nous ou passez à l\'atelier.', 'alignement' => 'gauche']),
            $this->n('colonnes', ['nombre' => '3'], [
                $this->carte('Téléphone', '<p><a href="tel:+33325000000">03 25 00 00 00</a></p><p>Du mardi au samedi, de 10 h à 18 h. Les ateliers ont lieu de 9 h 30 à 21 h 30, fermé le dimanche et le lundi.</p>'),
                $this->carte('Adresse', '<p>12 rue de la Pâtisserie<br>10000 Troyes</p><p>Parking à 100 m. Bus : arrêt Hôtel de ville.</p>'),
                $this->carte('Accès', '<p>L\'atelier est de plain-pied. Les plans de travail se règlent en hauteur.</p><p>Le <a href="'.$this->url('app_confort').'">mode confort</a> agrandit le site.</p>'),
            ]),
            $this->n('espace', ['hauteur' => 'petit']),
            $this->texte('<p>Pour annuler ou reporter une réservation, passez par <a href="'.$this->url('app_compte_reservations').'">vos réservations</a> : c\'est immédiat.</p>'),
        ];
    }

    private function faq(): array
    {
        return [
            $this->n('bloc-a-faq', ['titre' => 'Questions fréquentes', 'niveau' => '1', 'fond' => '', 'questions' => implode("\n", [
                'Dès quel âge peut-on venir ? | Dès 4 ans en duo avec un parent, dès 6 ans seul à l\'atelier. Les cours adultes sont ouverts à partir de 12 ans.',
                'Moins sucré, c\'est moins bon ? | Non : les fruits de saison et les épices remplacent une partie du sucre ajouté. Chaque recette indique combien de sucre on enlève.',
                'Mon enfant a une allergie, peut-il participer ? | Les allergènes sont indiqués sur chaque atelier. Signalez l\'allergie dans le champ « Allergies ou remarques » au moment de réserver.',
                'Jusqu\'à quand puis-je annuler ? | L\'annulation est gratuite jusqu\'à 48 heures avant l\'atelier (le délai exact est indiqué sur chaque créneau). Après, vous pouvez reporter une fois sur un autre créneau.',
                'On repart avec quoi ? | Avec son dessert et la recette, pour la refaire à la maison.',
            ])]),
            $this->texte('<p>Une autre question ? <a href="'.$this->url('app_contact').'">Écrivez-nous ou appelez l\'atelier</a>.</p>'),
        ];
    }

    private function accessibilite(): array
    {
        return [
            $this->titre('Accessibilité', 'h1'),
            $this->texte('<p>Chou\'zy accueille les enfants dès 4 ans et les grands-parents. Le site doit donc être facile à lire et à utiliser pour tout le monde.</p>'),
            $this->titre('Ce que le site propose'),
            $this->texte('<ul><li><strong>Mode confort</strong> : le bouton <b>Aa</b> en haut de chaque page agrandit les textes et les boutons. Les <a href="'.$this->url('app_confort').'">réglages d\'affichage</a> permettent de choisir la taille (jusqu\'à 200 %) et un contraste renforcé.</li><li><strong>Clavier</strong> : toutes les pages se parcourent avec la touche Tab. Un lien « Aller au contenu » permet de sauter le menu.</li><li><strong>Animations</strong> : si votre appareil demande moins d\'animations, le site les arrête.</li><li><strong>Zone enfants</strong> : les étapes des recettes peuvent être lues à voix haute (bouton « Écouter »).</li></ul>'),
            $this->titre('État de conformité'),
            $this->texte('<p>Le site n\'a pas encore été audité selon le RGAA. Cet audit est prévu avant la mise en ligne.</p>'),
            $this->titre('Signaler un problème'),
            $this->texte('<p>Si une page vous pose problème, appelez-nous au <a href="tel:+33325000000">03 25 00 00 00</a> : nous vous aiderons à réserver et nous corrigerons la page.</p>'),
            $this->n('espace', ['hauteur' => 'moyen']),
        ];
    }

    private function mentionsLegales(): array
    {
        return [
            $this->titre('Mentions légales', 'h1'),
            $this->titre('Éditeur du site'),
            $this->texte('<p>Chou\'zy, atelier de pâtisserie<br>12 rue de la Pâtisserie, 10000 Troyes<br>Téléphone : 03 25 00 00 00<br>Forme juridique et SIRET : <span class="a-completer">à compléter</span><br>Directeur de la publication : <span class="a-completer">à compléter</span></p>'),
            $this->titre('Hébergeur'),
            $this->texte('<p><span class="a-completer">Nom, adresse et téléphone de l\'hébergeur, à compléter avant la mise en ligne.</span></p>'),
            $this->titre('Projet universitaire'),
            $this->texte('<p>Ce site a été réalisé dans le cadre de la SAE 301 du BUT MMI de l\'IUT de Troyes.</p>'),
            $this->titre('Propriété intellectuelle'),
            $this->texte('<p>Les textes, le logo, la mascotte et les illustrations appartiennent à Chou\'zy. Les polices Baloo 2, DM Sans et Sniglet sont sous licence SIL Open Font License.</p>'),
            $this->titre('Données personnelles'),
            $this->texte('<p>Voir la page <a href="'.$this->url('app_confidentialite').'">Confidentialité</a>.</p>'),
            $this->n('espace', ['hauteur' => 'moyen']),
        ];
    }

    private function confidentialite(): array
    {
        return [
            $this->titre('Confidentialité', 'h1'),
            $this->texte('<p>Nous enregistrons seulement ce qui sert à réserver un atelier, à retirer une commande et à garder les étoiles des enfants.</p>'),
            $this->titre('Ce que nous enregistrons'),
            $this->texte('<ul><li><strong>Le compte famille</strong> : nom, e-mail, téléphone, mot de passe (chiffré) et code parent (chiffré).</li><li><strong>Les profils des enfants</strong> : prénom, date de naissance et badges gagnés. La date de naissance sert à proposer les bons ateliers ; le site ne la demande jamais à l\'enfant.</li><li><strong>Les réservations, commandes et cartes cadeaux</strong>.</li></ul><p>Sans compte, la zone enfants ne garde rien : le choix « à deux » ou « tout seul » reste dans la session du navigateur et disparaît à sa fermeture.</p>'),
            $this->titre('Cookies'),
            $this->texte('<p>Le site utilise seulement des cookies nécessaires : la session (connexion, panier, zone enfants) et vos réglages d\'affichage. Il n\'y a ni publicité ni mesure d\'audience, donc pas de bandeau de consentement.</p>'),
            $this->titre('Durée de conservation'),
            $this->texte('<p>Les données du compte sont gardées tant que le compte est actif, puis supprimées <span class="a-completer">3 ans</span> après la dernière activité. Les factures sont gardées 10 ans (obligation comptable).</p>'),
            $this->titre('Vos droits'),
            $this->texte('<p>Vous pouvez consulter et modifier vos informations dans <a href="'.$this->url('app_compte_informations').'">votre espace</a>, et supprimer le profil d\'un enfant à tout moment. Pour toute autre demande (accès, effacement, portabilité), appelez le 03 25 00 00 00. Vous pouvez aussi saisir la CNIL (cnil.fr).</p>'),
            $this->n('espace', ['hauteur' => 'moyen']),
        ];
    }

    private function n(string $code, array $reglages = [], ?array $enfants = null): array
    {
        return ['id' => 'd'.++$this->suivant, 'code' => $code, 'reglages' => $reglages] + (null === $enfants ? [] : ['enfants' => $enfants]);
    }

    private function titre(string $texte, string $niveau = 'h2', string $alignement = 'gauche'): array
    {
        return $this->n('titre', ['texte' => $texte, 'niveau' => $niveau, 'pate' => false, 'alignement' => $alignement]);
    }

    private function texte(string $html): array
    {
        return $this->n('texte', ['html' => $html, 'alignement' => 'gauche']);
    }

    private function carte(string $titre, string $html, string $cadre = 'carte'): array
    {
        return $this->n('groupe', ['marge' => 'aucun', 'cadre' => $cadre], [$this->titre($titre, 'h3'), $this->texte($html)]);
    }

    private function url(string $route): string
    {
        return $this->urls->generate($route);
    }
}

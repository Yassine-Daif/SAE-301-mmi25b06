<?php

namespace App\DataFixtures;

use App\Entity\Activite;
use App\Entity\Badge;
use App\Entity\BadgeObtenu;
use App\Entity\CarteCadeau;
use App\Entity\Categorie;
use App\Entity\Commande;
use App\Entity\Creneau;
use App\Entity\MessageContact;
use App\Validator\CreneauCoherentValidator;
use App\Entity\Defi;
use App\Entity\DemandeEnfant;
use App\Entity\EtapeRecette;
use App\Entity\LigneCommande;
use App\Entity\LigneReservation;
use App\Entity\Partenaire;
use App\Entity\Participant;
use App\Entity\Produit;
use App\Entity\Profil;
use App\Entity\Recette;
use App\Entity\RecetteTerminee;
use App\Entity\Reduction;
use App\Entity\Reservation;
use App\Entity\Tarif;
use App\Entity\Utilisateur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * Données de démonstration réalistes. Les dates sont calculées à partir d'aujourd'hui :
 * les créneaux sont donc toujours à venir, quel que soit le jour où l'on charge les fixtures.
 *
 * Comptes de test (LOCAL uniquement) :
 *   gerant@chouzy.fr  / gerant2026   → back-office
 *   sophie@exemple.fr / chouzy2026   → famille Léna (8 ans) + Théo (5 ans), code parent 1234
 *   martine@exemple.fr / chouzy2026  → grand-mère, mode confort, petit-fils Sacha (7 ans)
 *   lucas@exemple.fr  / chouzy2026   → adulte seul
 */
class AppFixtures extends Fixture
{
    private ObjectManager $om;
    private int $numeroReservation = 0;

    /** @var array<string, Tarif> */
    private array $tarifs = [];
    /** @var array<string, Badge> */
    private array $badges = [];
    /** @var array<string, Recette> */
    private array $recettes = [];
    /** @var array<string, Activite> */
    private array $activites = [];
    /** @var array<string, Partenaire> */
    private array $partenaires = [];
    /** @var array<string, Utilisateur> */
    private array $utilisateurs = [];
    /** @var array<string, Produit> */
    private array $produits = [];

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $this->om = $manager;

        $this->chargerTarifsEtReductions();
        $this->chargerBadgesRecettesDefis();
        $this->chargerActivites();
        $this->chargerUtilisateurs();
        $this->chargerBoutique();
        $manager->flush();

        $this->chargerCreneauxEtReservations();
        $this->chargerMessages();
        $this->chargerSuiviEnfants();
        $manager->flush();
    }

    // ------------------------------------------------------------------ Tarifs

    private function chargerTarifsEtReductions(): void
    {
        // code, libellé, critère affiché, prix (centimes), places, enfants, adultes
        $donnees = [
            ['enfant', 'Enfant 6 à 11 ans', 'Pour un enfant de 6 à 11 ans, seul à l\'atelier.', 4800, 1, 1, 0],
            ['duo_4_5', 'Duo 4-5 ans + parent', 'Un enfant de 4 ou 5 ans avec un adulte qui cuisine avec lui.', 6000, 2, 1, 1],
            ['duo_parent_enfant', 'Duo parent + enfant', 'Un adulte et un enfant de 6 à 11 ans sur le même plan de travail.', 8500, 2, 1, 1],
            ['famille', 'Famille', 'Deux adultes et deux enfants, un plan de travail pour quatre.', 15000, 4, 2, 2],
            ['adulte', 'Adulte', 'Pour une personne à partir de 12 ans.', 7500, 1, 0, 1],
            ['adultes_duo', 'Deux adultes', 'Deux personnes à partir de 12 ans, sur le même plan de travail.', 14000, 2, 0, 2],
            ['soiree_expert', 'Soirée expert', 'Une place pour une soirée animée par un partenaire.', 5900, 1, 0, 1],
            ['express', 'Atelier express', 'Une place pour un atelier court du soir.', 4900, 1, 0, 1],
            ['confort', 'Mode confort', 'Pour une personne âgée : petit groupe, assis, rythme doux.', 6000, 1, 0, 1],
            ['grand_parent_enfant', 'Grand-parent + petit-enfant', 'Un grand-parent et un enfant de 4 à 11 ans.', 8000, 2, 1, 1],
            ['stage', 'Stage vacances (3 matinées)', 'Pour un enfant de 6 à 11 ans, les trois matinées.', 13500, 1, 1, 0],
        ];
        foreach ($donnees as $ordre => [$code, $libelle, $critere, $prix, $places, $enfants, $adultes]) {
            $tarif = (new Tarif())->setCode($code)->setLibelle($libelle)->setCritere($critere)->setPrix($prix)
                ->setNbPlaces($places)->setNbEnfants($enfants)->setNbAdultes($adultes)->setOrdre($ordre);
            $this->om->persist($tarif);
            $this->tarifs[$code] = $tarif;
        }

        foreach ([
            'tom' => ['Tom Lefèvre', 'Coach running', 'Tom prépare des goûters pour les sportifs, sans sucre ajouté.', 'https://www.example.org/tom'],
            'julie' => ['Julie Moreau', 'Diététicienne', 'Julie explique comment réduire le sucre sans perdre le goût.', 'https://www.example.org/julie'],
            'ines' => ['Inès Haddad', 'Créatrice nutrition', 'Inès partage ses recettes healthy sur les réseaux.', null],
        ] as $cle => [$nom, $metier, $description, $lien]) {
            $partenaire = (new Partenaire())->setNom($nom)->setMetier($metier)->setDescription($description)->setLien($lien);
            $this->om->persist($partenaire);
            $this->partenaires[$cle] = $partenaire;
        }

        $this->om->persist((new Reduction())->setLibelle('2e enfant de la famille')->setRegle(Reduction::REGLE_FRATRIE)
            ->setMode(Reduction::MODE_POURCENTAGE)->setValeur(10));
        $this->om->persist((new Reduction())->setLibelle('Code de Tom, coach running')->setCode('COACHTOM')
            ->setValeur(10)->setDateFin(new \DateTimeImmutable('+2 months'))->setUtilisationsMax(50)->setUtilisations(12)
            ->setPartenaire($this->partenaires['tom']));
        $this->om->persist((new Reduction())->setLibelle('Code de Julie, diététicienne')->setCode('COACHJULIE')
            ->setValeur(15)->setDateFin(new \DateTimeImmutable('+3 months'))->setUtilisationsMax(30)->setUtilisations(4)
            ->setPartenaire($this->partenaires['julie']));
        $this->om->persist((new Reduction())->setLibelle('Code d\'Inès, 5 € offerts')->setCode('INESHEALTHY')
            ->setMode(Reduction::MODE_MONTANT)->setValeur(500)->setDateFin(new \DateTimeImmutable('+4 months'))
            ->setPartenaire($this->partenaires['ines']));
        $this->om->persist((new Reduction())->setLibelle('Ancien code de rentrée (expiré)')->setCode('RENTREE')
            ->setValeur(20)->setDateFin(new \DateTimeImmutable('-1 month')));
    }

    // ------------------------------------------------------- Recettes et badges

    private function chargerBadgesRecettesDefis(): void
    {
        foreach ([
            'cookies' => ['Roi des cookies', 'Tu as fait les cookies géants.', 'Fais une recette de cookies.', '🍪', 'recette', null],
            'muffins' => ['Pro du fouet', 'Tu as réussi les muffins à la banane.', 'Il faut bien fouetter…', '🥣', 'recette', null],
            'truffes' => ['Petit chocolatier', 'Tu as roulé tes truffes aux dattes.', 'Une recette toute ronde.', '🍫', 'recette', null],
            'premier' => ['Premier gâteau', 'Ta toute première recette terminée.', 'Termine une recette.', '🎉', 'progression', 1],
            'trois' => ['Fais 3 recettes', 'Trois recettes terminées, bravo !', 'Termine trois recettes.', '🏅', 'progression', 3],
            'arcenciel' => ['Défi arc-en-ciel', 'Tu as relevé le défi des muffins arc-en-ciel.', 'Relève le défi de la semaine.', '🌈', 'defi', null],
            'atelier' => ['Atelier n° 1', 'Tu es venu à ton premier atelier chez Chou\'zy.', 'Viens à un atelier.', '👩‍🍳', 'atelier', null],
        ] as $cle => [$nom, $description, $indice, $icone, $type, $seuil]) {
            $badge = (new Badge())->setNom($nom)->setDescription($description)->setIndice($indice)->setIcone($icone)
                ->setType($type)->setSeuilRecettes($seuil)->setOrdre(\count($this->badges));
            $this->om->persist($badge);
            $this->badges[$cle] = $badge;
        }

        $this->recettes['muffins'] = $this->recette('muffins-banane', 'Muffins à la banane', 'Des muffins moelleux où la banane remplace le sucre.', 35, 1, 6,
            "2 bananes bien mûres\n2 œufs\n150 g de farine\n1 sachet de levure\n50 g de compote de pommes\n1 pincée de cannelle",
            40, 'La banane bien mûre remplace le sucre.', $this->badges['muffins'], [
                ['Lave-toi les mains et mets ton tablier.', 'On se lave les mains !', null, null, null, false],
                ['Épluche les bananes et mets-les dans le grand bol.', 'On épluche les bananes.', "2 bananes\n1 grand bol", null, null, false],
                ['Écrase les bananes avec une fourchette.', 'On écrase avec la fourchette.', "1 fourchette", 120, 'Plus la banane est noire, plus elle est sucrée.', false],
                ['Ajoute les œufs et la compote, puis mélange.', 'On ajoute les œufs.', "2 œufs\n50 g de compote", null, null, false],
                ['Verse la farine, la levure et la cannelle, puis mélange doucement.', 'On verse la farine.', "150 g de farine\n1 sachet de levure", null, 'Ne mélange pas trop : les muffins restent moelleux.', false],
                ['Remplis les moules et demande à un adulte de les mettre au four 20 minutes à 180 °C.', 'Au four avec un adulte !', "6 moules", 1200, null, true],
            ]);
        $this->recettes['cookies'] = $this->recette('cookies-geants-pommes', 'Cookies géants aux pommes', 'Des cookies où la pomme remplace une partie du sucre.', 40, 2, 6,
            "1 pomme\n120 g de flocons d'avoine\n80 g de farine\n40 g de sucre complet\n1 œuf\n50 g de beurre mou\n50 g de pépites de chocolat",
            40, 'La pomme râpée apporte la douceur et le moelleux.', $this->badges['cookies'], [
                ['Râpe la pomme avec l\'aide d\'un adulte.', 'On râpe la pomme avec papa ou maman.', "1 pomme\n1 râpe", null, null, true],
                ['Mélange le beurre mou et le sucre complet.', 'On mélange le beurre.', "50 g de beurre\n40 g de sucre", 60, null, false],
                ['Ajoute l\'œuf, la pomme, les flocons et la farine.', 'On ajoute tout le reste.', "1 œuf\n120 g de flocons\n80 g de farine", null, null, false],
                ['Ajoute les pépites, puis forme 6 grosses boules.', 'On fait 6 boules.', "50 g de pépites", null, 'Mouille tes mains : la pâte ne colle plus.', false],
                ['Aplatis les boules et fais cuire 12 minutes à 180 °C.', 'Au four !', null, 720, null, true],
            ]);
        $this->recettes['arcenciel'] = $this->recette('muffins-arc-en-ciel', 'Muffins arc-en-ciel', 'Des couleurs naturelles : betterave, épinards, curcuma.', 50, 2, 8,
            "200 g de farine\n2 œufs\n100 g de yaourt\n60 g de sirop d'agave\n1 petite betterave cuite\n1 poignée d'épinards\n1 pincée de curcuma",
            30, 'Les légumes colorent sans colorant et ne se sentent pas.', null, [
                ['Prépare une pâte nature avec la farine, les œufs, le yaourt et le sirop.', 'On fait la pâte.', null, null, null, false],
                ['Partage la pâte dans trois bols.', 'Trois bols !', "3 bols", null, null, false],
                ['Ajoute la betterave mixée, les épinards mixés et le curcuma, un dans chaque bol.', 'On met les couleurs.', null, null, 'La betterave donne du rose, les épinards du vert.', false],
                ['Remplis les moules couche par couche, puis au four 20 minutes.', 'Couche par couche.', null, 1200, null, true],
            ]);
        $this->recettes['truffes'] = $this->recette('truffes-dattes-cacao', 'Truffes dattes et cacao', 'Sans cuisson, avec des dattes à la place du sucre.', 20, 1, 12,
            "150 g de dattes dénoyautées\n60 g de poudre d'amande\n2 cuillères de cacao\n1 cuillère d'eau",
            100, 'Les dattes sont naturellement sucrées : pas besoin de sucre.', $this->badges['truffes'], [
                ['Demande à un adulte de mixer les dattes avec l\'eau.', 'On mixe avec un adulte.', "150 g de dattes", null, null, true],
                ['Ajoute la poudre d\'amande et mélange avec les mains.', 'On malaxe !', "60 g d'amande", null, null, false],
                ['Fais de petites boules et roule-les dans le cacao.', 'On roule les boules.', "2 cuillères de cacao", null, null, false],
            ]);

        $lundi = new \DateTimeImmutable('monday this week');
        $this->om->persist((new Defi())->setTitre('Muffins arc-en-ciel')->setConsigne('Fais des muffins arc-en-ciel sans colorant !')
            ->setAstuce('La betterave donne du rose, les épinards du vert.')->setDateDebut($lundi)->setDateFin($lundi->modify('+6 days'))
            ->setRecette($this->recettes['arcenciel'])->setBadge($this->badges['arcenciel']));
        $this->om->persist((new Defi())->setTitre('Truffes de fête')->setConsigne('Prépare des truffes pour toute la famille.')
            ->setAstuce('Roule-les dans la noix de coco pour changer.')->setDateDebut($lundi->modify('+7 days'))->setDateFin($lundi->modify('+13 days'))
            ->setRecette($this->recettes['truffes']));
    }

    /** @param list<array{0: string, 1: string, 2: ?string, 3: ?int, 4: ?string, 5: bool}> $etapes */
    private function recette(string $slug, string $titre, string $resume, int $duree, int $difficulte, int $portions, string $ingredients, int $sucreEnMoins, string $secret, ?Badge $badge, array $etapes): Recette
    {
        $recette = (new Recette())->setSlug($slug)->setTitre($titre)->setResume($resume)->setDureeMinutes($duree)
            ->setDifficulte($difficulte)->setPortions($portions)->setIngredients($ingredients)->setSucreEnMoins($sucreEnMoins)
            ->setSecretDuChef($secret)->setBadge($badge);
        foreach ($etapes as $i => [$texte, $texteDuo, $ingr, $minuteur, $astuce, $aide]) {
            $recette->addEtape((new EtapeRecette())->setOrdre($i + 1)->setTexte($texte)->setTexteDuo($texteDuo)
                ->setIngredients($ingr)->setMinuteurSecondes($minuteur)->setAstuce($astuce)->setAideAdulte($aide));
        }
        $this->om->persist($recette);

        return $recette;
    }

    // --------------------------------------------------------------- Ateliers

    private function chargerActivites(): void
    {
        $donnees = [
            'cookies' => [
                'titre' => 'Cookies géants aux pommes', 'public' => Activite::PUBLIC_ENFANT, 'duree' => 90, 'ageMin' => 6, 'ageMax' => 11,
                'accroche' => 'Des cookies où la pomme remplace une partie du sucre.',
                'description' => 'Votre enfant prépare des cookies où la pomme remplace une partie du sucre. Il repart avec 6 cookies, un diplôme et la recette.',
                'deroule' => 'Accueil 10 min, préparation 50 min, cuisson et décoration 30 min.',
                'allergenes' => 'Gluten, œuf, lait. Une version sans gluten est possible sur demande.',
                'emporter' => '6 cookies, un diplôme et la recette', 'infoParents' => 'Non. Les parents peuvent partir et revenir à la fin.',
                'tarifs' => ['enfant'], 'recette' => 'cookies', 'sucre' => 40,
            ],
            'duo' => [
                'titre' => 'Petits chefs en duo', 'public' => Activite::PUBLIC_DUO, 'duree' => 60, 'ageMin' => 4, 'ageMax' => 5, 'accompagnement' => true,
                'accroche' => 'Les 4 et 5 ans cuisinent avec leur parent, recette en images.',
                'description' => 'Un atelier court où le parent et l\'enfant cuisinent ensemble des muffins à la banane. La recette est en images, lue à voix haute.',
                'deroule' => 'Accueil 5 min, recette 40 min, dégustation 15 min.', 'allergenes' => 'Gluten, œuf.',
                'emporter' => '6 muffins et un diplôme', 'infoParents' => 'Oui : un adulte cuisine avec l\'enfant.',
                'tarifs' => ['duo_4_5'], 'recette' => 'muffins', 'sucre' => 40,
            ],
            'tarte' => [
                'titre' => 'Tarte en famille', 'public' => Activite::PUBLIC_FAMILLE, 'duree' => 90, 'ageMin' => 6, 'accompagnement' => true,
                'accroche' => 'Parent et enfant sur le même plan de travail, une tarte à partager.',
                'description' => 'Une tarte aux fruits de saison, pâte à l\'avoine et crème légère. Chaque famille repart avec sa tarte et une photo souvenir.',
                'deroule' => 'Pâte 30 min, garniture 30 min, cuisson et photo 30 min.', 'allergenes' => 'Gluten, œuf, lait.',
                'emporter' => 'Une tarte pour 6 et une photo souvenir', 'infoParents' => 'Oui : c\'est un atelier à faire ensemble.',
                'tarifs' => ['duo_parent_enfant', 'famille'], 'sucre' => 30,
            ],
            'buche' => [
                'titre' => 'Bûche moins sucrée', 'public' => Activite::PUBLIC_ADULTE, 'duree' => 150, 'niveau' => 'confirme',
                'accroche' => 'La bûche de Noël, avec 40 % de sucre en moins.',
                'description' => 'Un biscuit roulé à la farine complète, une crème au chocolat noir et aux dattes. Technique et astuces pour réduire le sucre.',
                'deroule' => 'Biscuit 45 min, crème 45 min, montage et décor 60 min.', 'allergenes' => 'Gluten, œuf, lait, fruits à coque.',
                'emporter' => 'Votre bûche pour 8 et la fiche recette', 'tarifs' => ['adulte', 'adultes_duo'], 'sucre' => 40, 'enfantsMax' => 0,
            ],
            'soiree' => [
                'titre' => 'Soirée avec une diététicienne', 'public' => Activite::PUBLIC_ADULTE, 'duree' => 120,
                'accroche' => 'Comprendre le sucre et cuisiner trois desserts légers.',
                'description' => 'Julie, diététicienne, explique où se cache le sucre et comment le remplacer. Trois desserts dégustés pendant la soirée.',
                'deroule' => 'Échange 45 min, atelier 60 min, questions 15 min.', 'allergenes' => 'Selon les desserts, détail envoyé avant.',
                'tarifs' => ['soiree_expert'], 'partenaire' => 'julie', 'enfantsMax' => 0,
            ],
            'express' => [
                'titre' => 'Truffes express du soir', 'public' => Activite::PUBLIC_ADULTE, 'duree' => 60,
                'accroche' => 'Un atelier court après le travail.', 'description' => 'Des truffes sans sucre ajouté, à offrir ou à garder.',
                'deroule' => 'Atelier 50 min, emballage 10 min.', 'allergenes' => 'Fruits à coque.', 'emporter' => '20 truffes dans une boîte cadeau',
                'tarifs' => ['express'], 'recette' => 'truffes', 'sucre' => 100, 'enfantsMax' => 0,
            ],
            'stage' => [
                'titre' => 'Stage de Noël', 'public' => Activite::PUBLIC_ENFANT, 'duree' => 180, 'ageMin' => 6, 'ageMax' => 11,
                'accroche' => 'Trois matinées pendant les vacances pour préparer les desserts de fête.',
                'description' => 'Trois matinées pour apprendre les bases : pâte, crème, décor. Le dernier jour, les familles viennent goûter.',
                'deroule' => 'De 9 h 30 à 12 h 30, trois jours de suite.', 'allergenes' => 'Gluten, œuf, lait.',
                'emporter' => 'Les desserts de chaque jour et un livret', 'infoParents' => 'Non. Goûter des familles le dernier jour à 12 h.',
                'tarifs' => ['stage'], 'sucre' => 30,
            ],
            'grandsparents' => [
                'titre' => 'Grands-parents et petits-enfants', 'public' => Activite::PUBLIC_CONFORT, 'duree' => 90, 'ageMin' => 4, 'accompagnement' => true,
                'accroche' => 'Un moment à deux, assis, à un rythme doux.',
                'description' => 'Un atelier pensé pour les grands-parents : groupe de 6 duos, tout se fait assis, la recette est imprimée en grand.',
                'deroule' => 'Accueil avec une boisson chaude 15 min, recette 60 min, goûter 15 min.', 'allergenes' => 'Gluten, œuf.',
                'emporter' => 'Les gâteaux et la recette en grands caractères', 'infoParents' => 'Le grand-parent reste avec l\'enfant.',
                'tarifs' => ['grand_parent_enfant', 'confort'], 'recette' => 'muffins', 'sucre' => 40,
            ],
        ];

        foreach ($donnees as $cle => $d) {
            $activite = (new Activite())
                ->setTitre($d['titre'])->setSlug((string) (new AsciiSlugger('fr'))->slug($d['titre'])->lower())
                ->setAccroche($d['accroche'])->setDescription($d['description'])->setPublic($d['public'])->setNiveau($d['niveau'] ?? 'decouverte')
                ->setDureeMinutes($d['duree'])->setDeroule($d['deroule'] ?? null)->setAllergenes($d['allergenes'] ?? null)
                ->setAnimateur($cle === 'soiree' ? 'Julie Moreau' : ($cle === 'buche' ? 'Hugo, pâtissier' : 'Camille, pâtissière, formée à l\'accueil des enfants'))
                ->setAEmporter($d['emporter'] ?? null)->setAgeMin($d['ageMin'] ?? null)->setAgeMax($d['ageMax'] ?? null)
                ->setAccompagnementObligatoire($d['accompagnement'] ?? false)->setInfoParents($d['infoParents'] ?? null)
                ->setSucreEnMoins($d['sucre'] ?? null)
                ->setRecette(isset($d['recette']) ? $this->recettes[$d['recette']] : null)
                ->setPartenaire(isset($d['partenaire']) ? $this->partenaires[$d['partenaire']] : null);
            foreach ($d['tarifs'] as $code) {
                $activite->addTarif($this->tarifs[$code]);
            }
            $this->om->persist($activite);
            $this->activites[$cle] = $activite;
        }
    }

    // ------------------------------------------------------------- Comptes

    private function chargerUtilisateurs(): void
    {
        $gerant = $this->utilisateur('gerant@chouzy.fr', 'gerant2026', 'Claire', 'Durand', ['ROLE_ADMIN']);
        $gerant->setTelephone('03 25 00 00 00');

        $sophie = $this->utilisateur('sophie@exemple.fr', 'chouzy2026', 'Sophie', 'Martin');
        $sophie->setTelephone('06 12 34 56 78')->setCodeParent($this->hasher->hashPassword($sophie, '1234'));
        $sophie->addProfil((new Profil())->setPrenom('Sophie')->setType(Profil::TYPE_ADULTE)->setAvatar('👩'));
        $sophie->addProfil((new Profil())->setPrenom('Léna')->setDateNaissance(new \DateTimeImmutable('-8 years -3 months'))->setAvatar('🦊'));
        $sophie->addProfil((new Profil())->setPrenom('Théo')->setDateNaissance(new \DateTimeImmutable('-5 years -2 months'))->setAvatar('🐻'));

        $martine = $this->utilisateur('martine@exemple.fr', 'chouzy2026', 'Martine', 'Dubois');
        $martine->setTelephone('03 25 11 22 33')->setCodeParent($this->hasher->hashPassword($martine, '1234'));
        $martine->addProfil((new Profil())->setPrenom('Martine')->setType(Profil::TYPE_CONFORT)->setAvatar('👵'));
        $martine->addProfil((new Profil())->setPrenom('Sacha')->setDateNaissance(new \DateTimeImmutable('-7 years -6 months'))->setAvatar('🐙'));

        $lucas = $this->utilisateur('lucas@exemple.fr', 'chouzy2026', 'Lucas', 'Bernard');
        $lucas->addProfil((new Profil())->setPrenom('Lucas')->setType(Profil::TYPE_ADULTE)->setAvatar('🧑'));

        // D'autres familles, pour remplir les créneaux de démonstration.
        foreach (['Emma Petit', 'Nora Roux', 'Hugo Blanc', 'Inès Garnier', 'Paul Girard', 'Chloé Faure'] as $i => $nom) {
            [$prenom, $famille] = explode(' ', $nom);
            $u = $this->utilisateur((new AsciiSlugger('fr'))->slug($prenom)->lower().'@exemple.fr', 'chouzy2026', $prenom, $famille);
            $u->addProfil((new Profil())->setPrenom($prenom)->setType(Profil::TYPE_ADULTE));
            $u->addProfil((new Profil())->setPrenom(['Jade', 'Louis', 'Zoé', 'Adam', 'Mila', 'Tom'][$i])
                ->setDateNaissance(new \DateTimeImmutable(\sprintf('-%d years', 4 + $i))));
        }

        $this->utilisateurs += ['gerant' => $gerant, 'sophie' => $sophie, 'martine' => $martine, 'lucas' => $lucas];
    }

    /** @param list<string> $roles */
    private function utilisateur(string $email, string $motDePasse, string $prenom, string $nom, array $roles = []): Utilisateur
    {
        $u = (new Utilisateur())->setEmail($email)->setPrenom($prenom)->setNom($nom)->setRoles($roles);
        $u->setPassword($this->hasher->hashPassword($u, $motDePasse));
        $this->om->persist($u);
        $this->utilisateurs[$email] = $u;

        return $u;
    }

    // ------------------------------------------------------------- Boutique

    private function chargerBoutique(): void
    {
        $categories = [];
        // Les produits sont ceux des mockups de la maquette Figma (page « Mockups + flyers »), avec leurs vues.
        foreach (['tenue' => 'Tenue de chef', 'cuisine' => 'Cuisine et goûter', 'carnets' => 'Carnets et sacs'] as $slug => $nom) {
            $categories[$slug] = (new Categorie())->setNom($nom)->setSlug($slug)->setOrdre(\count($categories));
            $this->om->persist($categories[$slug]);
        }

        foreach ([
            ['carnet-recettes', 'Carnet de recettes Chou\'zy', 'Les recettes de l\'atelier, moins sucrées, avec les étapes illustrées et le mot de Chou\'zy. Pour cuisiner en famille.', 1500, 25, 'carnets', true, ['carnet-1', 'carnet-5', 'carnet-3', 'carnet-7', 'carnet-4', 'carnet-6', 'carnet-2']],
            ['tablier-chef-du-gouter', 'Tablier « Chef du goûter »', 'Tablier crème avec le nappage chocolat et Chou\'zy, liens noirs réglables.', 1690, 12, 'tenue', true, ['tablier-clair-1', 'tablier-clair-2', 'tablier-clair-3']],
            ['tablier-pas-touche', 'Tablier « Pas touche à mes choux ! »', 'Tablier chocolat avec le nappage doré et Chou\'zy, liens noirs réglables.', 1690, 2, 'tenue', false, ['tablier-chocolat-1', 'tablier-chocolat-2', 'tablier-chocolat-3']],
            ['toque-chouzy', 'Toque de chef Chou\'zy', 'Toque blanche avec le bandeau nappage chocolat et le logo Chou\'zy.', 1290, 10, 'tenue', false, ['toque-1']],
            ['tasse-pause-gouter', 'Tasse « Ma pause goûter »', 'Tasse blanche à anse noire, nappage chocolat sur le bord.', 1290, 18, 'cuisine', true, ['tasse-1', 'tasse-2', 'tasse-3', 'tasse-4']],
            ['planche-gravee', 'Planche à découper gravée', 'Planche en bois avec Chou\'zy gravé, rainure pour le jus.', 2490, 0, 'cuisine', false, ['planche-1']],
            ['tote-bag-chouzy', 'Tote bag Chou\'zy', 'Sac en toile crème, anses rouges, avec Chou\'zy et ses gourmandises.', 1490, 15, 'carnets', false, ['tote-1', 'tote-2', 'tote-3', 'tote-4']],
        ] as [$slug, $nom, $description, $prix, $stock, $categorie, $enAvant, $vues]) {
            $produit = (new Produit())->setSlug($slug)->setNom($nom)->setDescription($description)->setPrix($prix)
                ->setStock($stock)->setCategorie($categories[$categorie])->setEnAvant($enAvant)
                ->setGalerie(array_map(static fn (string $vue): string => $vue.'.jpg', $vues));
            $this->om->persist($produit);
            $this->produits[$slug] = $produit;
        }

        $this->commande('CMD-2026-0001', $this->utilisateurs['sophie'], Commande::STATUT_A_PREPARER, '-1 day', ['tablier-chef-du-gouter' => 1, 'toque-chouzy' => 1]);
        $this->commande('CMD-2026-0002', $this->utilisateurs['martine'], Commande::STATUT_PRETE, '-3 days', ['carnet-recettes' => 2]);
        $this->commande('CMD-2026-0003', $this->utilisateurs['lucas'], Commande::STATUT_RETIREE, '-12 days', ['tasse-pause-gouter' => 1, 'tote-bag-chouzy' => 1]);
        $this->commande('CMD-2026-0004', $this->utilisateurs['emma@exemple.fr'], Commande::STATUT_A_PREPARER, '-2 hours', ['tasse-pause-gouter' => 2]);
        // Sophie a une commande dans chaque état, pour montrer toutes les variantes de Mes commandes.
        $this->commande('CMD-2026-0005', $this->utilisateurs['sophie'], Commande::STATUT_PRETE, '-5 days', ['carnet-recettes' => 1, 'tote-bag-chouzy' => 2]);
        $this->commande('CMD-2026-0006', $this->utilisateurs['sophie'], Commande::STATUT_RETIREE, '-20 days', ['tasse-pause-gouter' => 2]);
        $this->commande('CMD-2026-0007', $this->utilisateurs['sophie'], Commande::STATUT_ANNULEE, '-2 months', ['toque-chouzy' => 1]);

        $carte = (new CarteCadeau())->setCode('CHZ-4F7K-2026')->setLibelle('Atelier enfant')->setMontantInitial(4800)->setSolde(4800)
            ->setDestinataire('Sacha')->setMessage('Pour mon petit chef préféré. Bisous, Mamie.')->setAcheteur($this->utilisateurs['martine']);
        $this->om->persist($carte);
    }

    /** @param array<string, int> $articles */
    private function commande(string $numero, Utilisateur $client, string $statut, string $quand, array $articles): void
    {
        $commande = (new Commande())->setNumero($numero)->setUtilisateur($client)->setStatut($statut)
            ->setDateCommande(new \DateTimeImmutable($quand));
        $total = 0;
        foreach ($articles as $slug => $quantite) {
            $produit = $this->produits[$slug];
            $commande->addLigne((new LigneCommande())->setProduit($produit)->setLibelle($produit->getNom())
                ->setQuantite($quantite)->setPrixUnitaire($produit->getPrix()));
            $total += $quantite * $produit->getPrix();
        }
        $this->om->persist($commande->setTotal($total));
    }

    // -------------------------------------------------- Créneaux et réservations

    private function chargerCreneauxEtReservations(): void
    {
        $aujourdhui = new \DateTimeImmutable('today');
        $mercredi = new \DateTimeImmutable('wednesday this week');
        // Un mercredi strictement à venir : le jour même, le créneau de 14 h ferme à midi et les tests de réservation échouaient l'après-midi.
        if ($mercredi <= $aujourdhui) {
            $mercredi = $mercredi->modify('+7 days');
        }
        $samedi = $mercredi->modify('+3 days');

        // Créneaux d'aujourd'hui, pour le tableau de bord et l'appel du jour. Pas d'atelier le dimanche, le lundi (fermé)
        // ni le vendredi (préparations) : ces jours-là, l'appel du jour est vide. Les heures (10 h et 11 h 30) ne chevauchent
        // aucun créneau de la semaine.
        $ouvertAujourdhui = \in_array((int) $aujourdhui->format('N'), [2, 3, 4, 6], true);
        if ($ouvertAujourdhui) {
            $duoDuJour = $this->creneau('duo', $aujourdhui, '10:00', 12, 6);
            $cookiesDuJour = $this->creneau('cookies', $aujourdhui, '11:30', 8, 8);
            if ($duoDuJour && $cookiesDuJour) {
                $this->reserver($duoDuJour, 'sophie', ['duo_4_5' => 1], [['Théo', true, 5], ['Sophie', false, null]]);
                $this->remplir($duoDuJour, 'duo_4_5', 4);
                $this->remplir($cookiesDuJour, 'enfant', 6);
            }
        }

        // Trois semaines de créneaux : mercredi, samedi et soirées.
        for ($semaine = 0; $semaine < 3; ++$semaine) {
            $mer = $mercredi->modify("+$semaine weeks");
            $sam = $samedi->modify("+$semaine weeks");

            $c1 = $this->creneau('cookies', $mer, '14:00', 8, 8);
            $c2 = $this->creneau('cookies', $mer, '16:00', 8, 8);
            if ($sam != $aujourdhui || !$ouvertAujourdhui) {
                $this->creneau('duo', $sam, '10:00', 12, 6);
            }
            $c4 = $this->creneau('tarte', $sam, '16:00', 12, 6);
            $this->creneau('buche', $mer->modify('+1 day'), '19:00', 10, 0);
            $this->creneau('soiree', $mer->modify('-1 day'), '19:00', 14, 0);
            $this->creneau('express', $mer, '18:30', 10, 0);
            $this->creneau('grandsparents', $mer->modify('-1 day'), '15:00', 12, 6);

            if (0 === $semaine && $c1 && $c2 && $c4) {
                // Mercredi 14 h presque complet, mercredi 16 h complet avec une liste d'attente.
                $this->reserver($c1, 'sophie', ['enfant' => 1], [['Léna', true, 8]], 'Allergie aux noix');
                $this->remplir($c1, 'enfant', 5);
                $this->remplir($c2, 'enfant', 8);
                $this->reserver($c2, 'martine', ['enfant' => 1], [['Sacha', true, 7]], null, Reservation::STATUT_LISTE_ATTENTE);
                $this->reserver($c2, 'lucas', ['enfant' => 1], [['Mila', true, 8]], null, Reservation::STATUT_LISTE_ATTENTE);
                $this->reserver($c4, 'emma@exemple.fr', ['famille' => 1], [['Emma', false, null], ['Paul', false, null], ['Jade', true, 7], ['Lou', true, 9]]);
            }
            if (1 === $semaine && $c4) {
                $this->reserver($c4, 'sophie', ['duo_parent_enfant' => 1], [['Sophie', false, null], ['Léna', true, 8]], null, Reservation::STATUT_SUR_PLACE);
            }
        }

        // Stage pendant les vacances (du mardi au jeudi de la 3e semaine), 3 matinées.
        $stage = $this->creneau('stage', $mercredi->modify('+13 days'), '09:30', 10, 10);
        if ($stage) {
            $stage->setFin($stage->getDebut()->modify('+2 days +3 hours'));
            $this->remplir($stage, 'stage', 4);
        }

        // Un atelier passé, pour l'historique « Mes réservations ».
        $passe = $this->creneau('cookies', $mercredi->modify('-14 days'), '14:00', 8, 8);
        if ($passe) {
            $passe->setStatut(Creneau::STATUT_FERME);
            $this->reserver($passe, 'sophie', ['enfant' => 1], [['Léna', true, 8]]);
        }
    }

    /** Messages du formulaire de contact : les mêmes que la migration Version20261215160000 met en ligne. */
    private function chargerMessages(): void
    {
        $this->om->persist((new MessageContact())->setNom('Nadia Benali')->setEmail('nadia@exemple.fr')->setSujet('reservation')
            ->setMessage("Bonjour, je travaille le mercredi. Est-ce que ma mère peut accompagner mon fils de 5 ans à l'atelier duo à ma place ?")
            ->setEnvoyeLe(new \DateTimeImmutable('-40 minutes')));
        $this->om->persist((new MessageContact())->setNom('Hugo Lambert')->setEmail('hugo@exemple.fr')->setSujet('boutique')
            ->setMessage("Bonjour, j'ai commandé un kit cookies samedi. Je peux venir le chercher à l'atelier plutôt qu'attendre la livraison ?")
            ->setEnvoyeLe(new \DateTimeImmutable('-1 day')));
        $this->om->persist((new MessageContact())->setNom('Julie Moreau')->setEmail('julie.dieteticienne@exemple.fr')->setSujet('autre')
            ->setMessage("Bonjour, je suis diététicienne à Troyes. J'aimerais animer une soirée sur les goûters de sportif avec vous. On peut en parler ?")
            ->setEnvoyeLe(new \DateTimeImmutable('-4 days'))
            ->repondre("Bonjour Julie, avec plaisir ! Je vous appelle cette semaine pour fixer un jeudi soir. Claire"));
        $this->om->persist((new MessageContact())->setNom('Claire Martin')->setEmail('claire@exemple.fr')->setSujet('groupe')
            ->setMessage("Bonjour, peut-on fêter l'anniversaire de ma fille (8 ans) à l'atelier un samedi, avec 8 enfants ? Merci !")
            ->setEnvoyeLe(new \DateTimeImmutable('-3 hours')));
        $this->om->persist((new MessageContact())->setNom('Paul Durand')->setEmail('paul@exemple.fr')->setSujet('reservation')
            ->setMessage('Bonjour, mon fils est allergique aux fruits à coque. Peut-il faire l\'atelier cookies ?')
            ->setEnvoyeLe(new \DateTimeImmutable('-2 days'))
            ->repondre("Bonjour, oui : l'atelier cookies n'utilise pas de fruits à coque. Signalez l'allergie au moment de réserver, l'animatrice sera prévenue."));
    }

    /** Pas de créneau un jour férié (l'atelier est fermé) : la méthode rend alors null. */
    private function creneau(string $activite, \DateTimeImmutable $jour, string $heure, int $capacite, ?int $enfantsMax): ?Creneau
    {
        if (CreneauCoherentValidator::estFerie($jour)) {
            return null;
        }
        [$h, $m] = explode(':', $heure);
        $debut = $jour->setTime((int) $h, (int) $m);
        $a = $this->activites[$activite];
        $creneau = (new Creneau())->setActivite($a)->setDebut($debut)->setFin($debut->modify('+'.$a->getDureeMinutes().' minutes'))
            ->setCapacite($capacite)->setEnfantsMax($enfantsMax)
            ->setDateLimiteReservation($debut->modify('-2 hours'));
        $this->om->persist($creneau);

        return $creneau;
    }

    /**
     * @param array<string, int>                     $formules     code du tarif => quantité
     * @param list<array{0: string, 1: bool, 2: ?int}> $participants prénom, enfant ?, âge
     */
    private function reserver(Creneau $creneau, string $client, array $formules, array $participants, ?string $remarques = null, string $statut = Reservation::STATUT_CONFIRMEE): Reservation
    {
        $reservation = (new Reservation())->setNumero(\sprintf('RES-2026-%04d', ++$this->numeroReservation))
            ->setUtilisateur($this->utilisateurs[$client])->setCreneau($creneau)->setStatut($statut)->setRemarques($remarques)
            ->setDateCreation((new \DateTimeImmutable())->modify(\sprintf('-%d hours', 100 - $this->numeroReservation)));
        $places = $enfants = $brut = 0;
        foreach ($formules as $code => $quantite) {
            $tarif = $this->tarifs[$code];
            $reservation->addLigne((new LigneReservation())->setTarif($tarif)->setLibelle($tarif->getLibelle())
                ->setQuantite($quantite)->setPrixUnitaire($tarif->getPrix()));
            $places += $quantite * $tarif->getNbPlaces();
            $enfants += $quantite * $tarif->getNbEnfants();
            $brut += $quantite * $tarif->getPrix();
        }
        foreach ($participants as [$prenom, $enfant, $age]) {
            $reservation->addParticipant((new Participant())->setPrenom($prenom)->setEnfant($enfant)->setAge($age));
        }
        $reservation->setNbPlaces($places)->setNbEnfants($enfants)->setMontantBrut($brut)->setMontantTotal($brut)
            ->setModePaiement(Reservation::STATUT_SUR_PLACE === $statut ? Reservation::PAIEMENT_SUR_PLACE : (Reservation::STATUT_CONFIRMEE === $statut ? Reservation::PAIEMENT_CARTE : null))
            ->setDatePaiement(Reservation::STATUT_CONFIRMEE === $statut ? $reservation->getDateCreation() : null);
        $creneau->getReservations()->add($reservation);
        $this->om->persist($reservation);

        return $reservation;
    }

    /** Ajoute des réservations d'autres familles jusqu'à $nombre réservations de la formule. */
    private function remplir(Creneau $creneau, string $tarif, int $nombre): void
    {
        $familles = ['emma@exemple.fr', 'nora@exemple.fr', 'hugo@exemple.fr', 'ines@exemple.fr', 'paul@exemple.fr', 'chloe@exemple.fr', 'lucas', 'martine'];
        $prenoms = ['Jade', 'Louis', 'Zoé', 'Adam', 'Mila', 'Tom', 'Rose', 'Nino'];
        for ($i = 0; $i < $nombre && $creneau->getPlacesRestantes() >= $this->tarifs[$tarif]->getNbPlaces(); ++$i) {
            $participants = [[$prenoms[$i % 8], true, 4 === $creneau->getActivite()->getAgeMin() ? 5 : 7 + $i % 4]];
            if ($this->tarifs[$tarif]->getNbAdultes() > 0) {
                $participants[] = ['Parent de '.$prenoms[$i % 8], false, null];
            }
            $this->reserver($creneau, $familles[$i % 8], [$tarif => 1], $participants);
        }
    }

    // ---------------------------------------------------- Zone enfants

    private function chargerSuiviEnfants(): void
    {
        $lena = $this->utilisateurs['sophie']->getProfils()[1];
        $this->om->persist((new RecetteTerminee())->setProfil($lena)->setRecette($this->recettes['muffins'])->setDate(new \DateTimeImmutable('-10 days')));
        $this->om->persist((new RecetteTerminee())->setProfil($lena)->setRecette($this->recettes['truffes'])->setDate(new \DateTimeImmutable('-3 days')));
        foreach (['premier', 'muffins', 'truffes', 'atelier'] as $cle) {
            $this->om->persist((new BadgeObtenu())->setProfil($lena)->setBadge($this->badges[$cle]));
        }
        $this->om->persist((new DemandeEnfant())->setProfil($lena)->setActivite($this->activites['cookies']));
        $this->om->persist((new DemandeEnfant())->setProfil($this->utilisateurs['sophie']->getProfils()[2])->setActivite($this->activites['duo']));
    }
}

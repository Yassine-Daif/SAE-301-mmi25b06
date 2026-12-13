<?php

namespace App\Bibliotheque;

use Symfony\Component\Asset\Packages;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Les réglages que le constructeur propose pour chaque bloc, et leur traduction en props du composant.
 *
 * Types de champ : texte, long (zone de texte), html, nombre, lien (adresse comme « /ateliers »),
 * image (photo de assets/images/cz), choix (liste fermée), case (oui/non),
 * lignes (une ligne par élément, les parties séparées par « | », dans l'ordre de « parties »).
 */
final class SchemaBlocs
{
    private const FOND = ['type' => 'choix', 'libelle' => 'Fond', 'options' => ['' => 'Transparent', 'creme' => 'Crème', 'pate' => 'Pâte'], 'defaut' => ''];

    private const BLOCS = [
        'bloc-a-heros' => [
            'surtitre' => ['type' => 'texte', 'libelle' => 'Surtitre', 'defaut' => 'Atelier de pâtisserie healthy à Troyes'],
            'titre' => ['type' => 'texte', 'libelle' => 'Titre', 'defaut' => 'Moins de sucre, autant de gourmandise'],
            'texte' => ['type' => 'long', 'libelle' => 'Texte', 'defaut' => 'Des cours pour apprendre à faire des gâteaux plus sains, sans perdre le plaisir.'],
            'boutons' => ['type' => 'lignes', 'libelle' => 'Boutons (texte | lien)', 'parties' => ['texte', 'href'], 'defaut' => "Voir les cours | /creneaux\nOffrir un atelier | /offrir"],
            'chiffres' => ['type' => 'lignes', 'libelle' => 'Chiffres clés (valeur | légende)', 'parties' => ['valeur', 'libelle'], 'defaut' => "−30 % | de sucre en moyenne\n8 | personnes par cours"],
            'photo' => ['type' => 'image', 'libelle' => 'Photo', 'defaut' => 'images/cz/ph-entremets-pecan.jpg'],
            'titreFond' => ['type' => 'case', 'libelle' => 'Titre animé (trait qui se dessine)', 'defaut' => true],
            'fond' => ['defaut' => 'creme'] + self::FOND,
        ],
        'bloc-a-prochains-cours' => [
            'surtitre' => ['type' => 'texte', 'libelle' => 'Surtitre', 'defaut' => 'Calendrier'],
            'titre' => ['type' => 'texte', 'libelle' => 'Titre', 'defaut' => 'Les prochains cours'],
            'nombre' => ['type' => 'nombre', 'libelle' => 'Nombre de cours', 'defaut' => 3],
            'adultes' => ['type' => 'case', 'libelle' => 'Cours adultes seulement', 'defaut' => false],
            'fond' => self::FOND,
        ],
        'bloc-a-trois-points' => [
            'surtitre' => ['type' => 'texte', 'libelle' => 'Surtitre', 'defaut' => 'Notre façon de faire'],
            'titre' => ['type' => 'texte', 'libelle' => 'Titre', 'defaut' => 'Moins de sucre, sans perdre le goût'],
            'points' => ['type' => 'lignes', 'libelle' => 'Points (titre | texte)', 'parties' => ['titre', 'texte'], 'defaut' => "Des sucres choisis | Fruits mûrs, sucre de coco, miel : on remplace, on ne supprime pas.\nDes petits groupes | Huit personnes au plus, pour que la cheffe voie chaque geste.\nVous repartez avec | Vos gâteaux et la fiche recette."],
            'fond' => ['defaut' => 'pate'] + self::FOND,
        ],
        'bloc-a-bandeau-photo' => [
            'surtitre' => ['type' => 'texte', 'libelle' => 'Surtitre', 'defaut' => 'En famille'],
            'titre' => ['type' => 'texte', 'libelle' => 'Titre', 'defaut' => 'Un après-midi les mains dans la farine'],
            'texte' => ['type' => 'long', 'libelle' => 'Texte', 'defaut' => 'Parents, grands-parents et enfants cuisinent ensemble.'],
            'boutonTexte' => ['type' => 'texte', 'libelle' => 'Texte du bouton', 'defaut' => 'Les ateliers famille'],
            'boutonLien' => ['type' => 'lien', 'libelle' => 'Lien du bouton', 'defaut' => '/ateliers'],
            'photo' => ['type' => 'image', 'libelle' => 'Photo', 'defaut' => 'images/cz/ph-famille.jpg'],
            'inverse' => ['type' => 'case', 'libelle' => 'Photo à droite', 'defaut' => false],
            'tentacule' => ['type' => 'case', 'libelle' => 'Photo à tentacule', 'defaut' => false],
            'fond' => self::FOND,
        ],
        'bloc-a-bandeau-chocolat' => [
            'surtitre' => ['type' => 'texte', 'libelle' => 'Surtitre', 'defaut' => 'Carte cadeau'],
            'titre' => ['type' => 'texte', 'libelle' => 'Titre', 'defaut' => 'Offrez un moment gourmand'],
            'texte' => ['type' => 'long', 'libelle' => 'Texte', 'defaut' => 'Une carte valable un an sur tous les ateliers et la boutique.'],
            'boutonTexte' => ['type' => 'texte', 'libelle' => 'Texte du bouton', 'defaut' => 'Offrir une carte'],
            'boutonLien' => ['type' => 'lien', 'libelle' => 'Lien du bouton', 'defaut' => '/offrir'],
            'cadeau' => ['type' => 'case', 'libelle' => 'Montrer la carte cadeau', 'defaut' => true],
            'photo' => ['type' => 'image', 'libelle' => 'Sinon, photo ronde', 'defaut' => ''],
        ],
        'bloc-a-grille' => [
            'titre' => ['type' => 'texte', 'libelle' => 'Titre', 'defaut' => 'Nos ateliers'],
            'source' => ['type' => 'choix', 'libelle' => 'Contenu', 'options' => ['ateliers' => 'Ateliers', 'ateliers_adultes' => 'Ateliers adultes', 'recettes' => 'Recettes', 'produits' => 'Produits'], 'defaut' => 'ateliers'],
            'nombre' => ['type' => 'nombre', 'libelle' => 'Nombre de cartes', 'defaut' => 6],
            'fond' => self::FOND,
        ],
        'bloc-a-texte' => [
            'titre' => ['type' => 'texte', 'libelle' => 'Titre', 'defaut' => 'Qui sommes-nous ?'],
            'html' => ['type' => 'html', 'libelle' => 'Texte (HTML simple : h2, h3, p, ul, li, a, strong, em)', 'defaut' => '<p>Chou\'zy est un atelier de pâtisserie healthy installé à Troyes.</p>'],
            'fond' => self::FOND,
        ],
        'bloc-a-contact' => [
            'titre' => ['type' => 'texte', 'libelle' => 'Titre', 'defaut' => 'Nous trouver'],
            'adresse' => ['type' => 'long', 'libelle' => 'Adresse', 'defaut' => "12 rue de la Cité\n10000 Troyes"],
            'telephone' => ['type' => 'texte', 'libelle' => 'Téléphone', 'defaut' => ''],
            'email' => ['type' => 'texte', 'libelle' => 'E-mail', 'defaut' => ''],
            'horaires' => ['type' => 'long', 'libelle' => 'Horaires', 'defaut' => ''],
            'acces' => ['type' => 'long', 'libelle' => 'Accès', 'defaut' => ''],
            'fond' => self::FOND,
        ],
        'bloc-a-faq' => [
            'titre' => ['type' => 'texte', 'libelle' => 'Titre', 'defaut' => 'Questions fréquentes'],
            'questions' => ['type' => 'lignes', 'libelle' => 'Questions (question | réponse)', 'parties' => ['question', 'reponse'], 'defaut' => 'Faut-il savoir cuisiner ? | Non, les cours débutants partent de zéro.'],
            'tentacule' => ['type' => 'case', 'libelle' => 'Version à tentacule', 'defaut' => false],
            'fond' => self::FOND,
        ],
        'bloc-a-portes' => [
            'titreEnfants' => ['type' => 'texte', 'libelle' => 'Porte enfants : titre', 'defaut' => 'Les petits chefs'],
            'texteEnfants' => ['type' => 'texte', 'libelle' => 'Porte enfants : texte', 'defaut' => 'Recettes en images, défis, badges et ateliers dès 4 ans.'],
            'titreAdultes' => ['type' => 'texte', 'libelle' => 'Porte adultes : titre', 'defaut' => 'Entre grands'],
            'texteAdultes' => ['type' => 'texte', 'libelle' => 'Porte adultes : texte', 'defaut' => 'Cours de pâtisserie healthy, ateliers en duo et cartes cadeaux.'],
        ],
        'bloc-e-accueil' => [
            'titre' => ['type' => 'texte', 'libelle' => 'Titre', 'defaut' => 'Salut, petit chef !'],
            'texte' => ['type' => 'texte', 'libelle' => 'Bulle', 'defaut' => 'Aujourd\'hui, on prépare quoi ?'],
            'boutonTexte' => ['type' => 'texte', 'libelle' => 'Texte du bouton', 'defaut' => 'On cuisine !'],
            'boutonLien' => ['type' => 'lien', 'libelle' => 'Lien du bouton', 'defaut' => '/enfants/recettes'],
        ],
        'bloc-e-carte-etoiles' => [
            'titre' => ['type' => 'texte', 'libelle' => 'Titre', 'defaut' => 'Ma carte d\'étoiles'],
            'gagnees' => ['type' => 'nombre', 'libelle' => 'Étoiles gagnées (exemple)', 'defaut' => 4],
            'objectif' => ['type' => 'nombre', 'libelle' => 'Étoiles pour le diplôme', 'defaut' => 10],
        ],
        'bloc-e-choisis-dessert' => [
            'titre' => ['type' => 'texte', 'libelle' => 'Titre', 'defaut' => 'Choisis ton dessert'],
            'nombre' => ['type' => 'nombre', 'libelle' => 'Nombre de recettes', 'defaut' => 3],
        ],
        'bloc-e-tuiles' => [
            'titre' => ['type' => 'texte', 'libelle' => 'Titre', 'defaut' => 'Et maintenant ?'],
        ],
        'bloc-e-montre-parents' => [
            'titre' => ['type' => 'texte', 'libelle' => 'Titre', 'defaut' => 'Tu as trouvé ton atelier ?'],
            'texte' => ['type' => 'texte', 'libelle' => 'Texte', 'defaut' => 'Montre-le à tes parents : ce sont eux qui réservent.'],
        ],
    ];

    public function __construct(
        private readonly Catalogue $catalogue,
        private readonly Packages $packages,
        #[Autowire('%kernel.project_dir%/assets/images/cz')]
        private readonly string $dossierImages,
    ) {
    }

    /** @return array<string, array<string, array<string, mixed>>> les champs de chaque bloc, par code */
    public function champs(): array
    {
        return self::BLOCS;
    }

    /** @return array<string, mixed> les réglages par défaut d'un bloc qu'on vient d'ajouter */
    public function defauts(string $code): array
    {
        return array_map(static fn (array $champ) => $champ['defaut'], self::BLOCS[$code] ?? []);
    }

    /** @return list<string> chemins logiques des photos (« images/cz/ph-… »), pour les champs image */
    public function images(): array
    {
        $images = array_map(static fn (string $f) => 'images/cz/'.basename($f), glob($this->dossierImages.'/{ph-,p-}*.{jpg,svg}', \GLOB_BRACE) ?: []);
        sort($images);

        return $images;
    }

    /**
     * Les blocs d'une page, prêts pour component() : nom du composant et props.
     * Un bloc inconnu (supprimé de la bibliothèque depuis) est ignoré, pour qu'une vieille page s'affiche quand même.
     *
     * @param list<array{code: string, reglages?: array<string, mixed>}> $blocs
     *
     * @return list<array{composant: string, props: array<string, mixed>}>
     */
    public function pourRendu(array $blocs): array
    {
        $rendu = [];
        foreach ($blocs as $bloc) {
            $code = $bloc['code'] ?? '';
            $fiche = $this->catalogue->trouver($code);
            if (null === $fiche || !isset(self::BLOCS[$code])) {
                continue;
            }
            $rendu[] = ['composant' => $fiche['composant'], 'props' => $this->props($code, $bloc['reglages'] ?? [])];
        }

        return $rendu;
    }

    /** @param array<string, mixed> $reglages */
    private function props(string $code, array $reglages): array
    {
        $props = [];
        foreach (self::BLOCS[$code] as $nom => $champ) {
            $valeur = $reglages[$nom] ?? $champ['defaut'];
            $props[$nom] = match ($champ['type']) {
                'case' => (bool) $valeur,
                'nombre' => max(0, min(24, (int) $valeur)),
                'image' => '' === $valeur ? null : $this->packages->getUrl((string) $valeur),
                'choix' => \array_key_exists((string) $valeur, $champ['options']) ? ((string) $valeur ?: null) : null,
                'lignes' => $this->lignes((string) $valeur, $champ['parties']),
                default => '' === trim((string) $valeur) ? null : (string) $valeur,
            };
        }

        // Les blocs attendent un bouton sous la forme {texte, href}.
        if (\array_key_exists('boutonTexte', $props)) {
            $props['bouton'] = $props['boutonTexte'] ? ['texte' => $props['boutonTexte'], 'href' => $props['boutonLien'] ?? '#'] : null;
            unset($props['boutonTexte'], $props['boutonLien']);
        }

        return array_filter($props, static fn ($v) => null !== $v);
    }

    /**
     * @param list<string> $parties
     *
     * @return list<array<string, string>>
     */
    private function lignes(string $texte, array $parties): array
    {
        $elements = [];
        foreach (preg_split('/\R/', $texte) as $ligne) {
            if ('' === trim($ligne)) {
                continue;
            }
            $morceaux = array_map('trim', explode('|', $ligne, \count($parties)));
            $elements[] = array_combine($parties, array_pad($morceaux, \count($parties), ''));
        }

        return $elements;
    }
}

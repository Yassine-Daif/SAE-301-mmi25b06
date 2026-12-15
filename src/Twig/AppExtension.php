<?php

namespace App\Twig;

use App\Entity\Activite;
use App\Entity\Produit;
use App\Entity\Recette;
use App\Service\Confort;
use App\Service\PanierService;
use Symfony\Component\Asset\Packages;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

/** Filtres et fonctions Twig propres à Chou'zy. */
final class AppExtension
{
    public function __construct(
        private readonly Confort $confort,
        private readonly PanierService $panier,
        private readonly RequestStack $requestStack,
        private readonly Packages $packages,
    ) {
    }

    /**
     * Photos de la DA (assets/images/cz/) utilisées quand le gérant n'a pas encore mis d'image.
     * Le premier mot de la liste trouvé dans le titre choisit la photo (l'ordre compte).
     */
    private const PHOTOS = [
        'cookie' => 'ph-enfant-toque', 'arc-en-ciel' => 'ph-muffins-arc-en-ciel', 'muffin' => 'ph-enfant-fouet',
        'chocolat' => 'ph-dome-chocolat', 'truffe' => 'ph-dome-chocolat', 'bûche' => 'ph-dome-chocolat',
        'fraise' => 'ph-verrines-fraise', 'verrine' => 'ph-verrines-fraise', 'framboise' => 'ph-fondant-framboise',
        'pomme' => 'ph-tarte-pommes', 'tarte' => 'ph-tarte-pommes', 'éclair' => 'ph-eclairs', 'pécan' => 'ph-entremets-pecan',
        'caramel' => 'ph-entremets-caramel',
        'duo' => 'ph-duo-maman', 'famille' => 'ph-famille', 'grands-parents' => 'ph-duo-papa', 'noël' => 'ph-enfant-cheffe',
        'diététicienne' => 'ph-verrines-fraise', 'fruit' => 'ph-gateau-fruits',
    ];
    private const PHOTOS_SECOURS = ['ph-gateau-fruits', 'ph-entremets-caramel', 'ph-eclairs', 'ph-fondant-framboise', 'ph-enfant-cheffe'];

    private const ILLUSTRATIONS = ['eclair', 'chou', 'cookie', 'cupcake', 'donut', 'macaron-rose', 'macaron-citron', 'madeleine', 'tartelette', 'croissant', 'brownie', 'cannele', 'religieuse', 'millefeuille'];

    /** Pâtisserie dessinée choisie par mot-clé, avant le choix au hasard (même ordre que PHOTOS). */
    private const ILLUSTRATIONS_MOTS = [
        'cookie' => 'cookie', 'muffin' => 'cupcake', 'cupcake' => 'cupcake', 'chocolat' => 'macaron-choco', 'truffe' => 'macaron-choco',
        'citron' => 'tarte-citron', 'tarte' => 'tartelette', 'pomme' => 'tartelette', 'éclair' => 'eclair', 'chou' => 'chou',
        'madeleine' => 'madeleine', 'banane' => 'cupcake', 'gâteau' => 'gateau', 'bûche' => 'gateau', 'moule' => 'madeleine',
        'tablier' => 'chou', 'carnet' => 'macaron-rose', 'livre' => 'macaron-rose', 'fouet' => 'religieuse',
    ];

    /** {{ illustration('Moule à muffins') }} : une pâtisserie dessinée de la DA, toujours la même pour un même texte. */
    #[AsTwigFunction('illustration')]
    public function illustration(string $texte): string
    {
        $minuscules = mb_strtolower($texte);
        foreach (self::ILLUSTRATIONS_MOTS as $mot => $dessin) {
            if (str_contains($minuscules, $mot)) {
                return $this->packages->getUrl(\sprintf('images/cz/p-%s.svg', $dessin));
            }
        }

        return $this->packages->getUrl(\sprintf('images/cz/p-%s.svg', self::ILLUSTRATIONS[crc32($texte) % \count(self::ILLUSTRATIONS)]));
    }

    /**
     * {{ photo(activite) }}, {{ photo(recette) }}, {{ photo(produit) }} ou {{ photo('tarte') }} : URL d'une photo.
     * L'image envoyée dans le back-office passe en premier.
     */
    #[AsTwigFunction('photo')]
    public function photo(Activite|Recette|Produit|string|null $sujet): string
    {
        if (\is_object($sujet) && $sujet->getImage()) {
            $dossier = match (true) {
                $sujet instanceof Activite => 'activites',
                $sujet instanceof Recette => 'recettes',
                default => 'produits',
            };

            return $this->packages->getUrl(\sprintf('uploads/%s/%s', $dossier, $sujet->getImage()));
        }
        if ($sujet instanceof Produit && $sujet->getGalerie()) {
            return $this->packages->getUrl('images/produits/'.$sujet->getGalerie()[0]);
        }
        $texte = mb_strtolower(match (true) {
            $sujet instanceof Produit => (string) $sujet->getNom(),
            \is_object($sujet) => (string) $sujet->getTitre(),
            default => (string) $sujet,
        });
        $fichier = null;
        foreach (self::PHOTOS as $mot => $photo) {
            if (str_contains($texte, $mot)) {
                $fichier = $photo;
                break;
            }
        }
        $fichier ??= self::PHOTOS_SECOURS[crc32($texte) % \count(self::PHOTOS_SECOURS)];

        return $this->packages->getUrl('images/cz/'.$fichier.'.jpg');
    }

    /**
     * {% for url in photos_produit(produit) %} : toutes les vues d'un produit pour la galerie de sa fiche,
     * l'image envoyée dans le back-office d'abord.
     *
     * @return list<string>
     */
    #[AsTwigFunction('photos_produit')]
    public function photosProduit(Produit $produit): array
    {
        $photos = $produit->getImage() ? [$this->photo($produit)] : [];
        foreach ($produit->getGalerie() as $fichier) {
            $photos[] = $this->packages->getUrl('images/produits/'.$fichier);
        }

        return $photos ?: [$this->photo($produit)];
    }

    /** {{ 4800|prix }} → « 48 € » ; {{ 1290|prix }} → « 12,90 € » (les prix sont stockés en centimes). */
    #[AsTwigFilter('prix')]
    public function prix(?int $centimes): string
    {
        if (null === $centimes) {
            return '';
        }
        $decimales = 0 === $centimes % 100 ? 0 : 2;

        return number_format($centimes / 100, $decimales, ',', "\u{202F}").' €';
    }

    /** {{ 90|duree }} → « 1 h 30 ». */
    #[AsTwigFilter('duree')]
    public function duree(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return match (true) {
            0 === $h => $m.' min',
            0 === $m => $h.' h',
            default => \sprintf('%d h %02d', $h, $m),
        };
    }

    /** @return array{actif: bool, taille: int, contraste: bool} */
    #[AsTwigFunction('confort')]
    public function confort(): array
    {
        return $this->confort->reglages();
    }

    #[AsTwigFunction('panier_nombre')]
    public function panierNombre(): int
    {
        $request = $this->requestStack->getCurrentRequest();

        // Ne démarre pas de session juste pour afficher 0.
        return $request?->hasPreviousSession() ? $this->panier->nombreArticles() : 0;
    }
}

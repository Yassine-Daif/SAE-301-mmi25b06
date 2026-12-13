<?php

namespace App\Bibliotheque;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Fiches des labos de Lilian (public/labo-fichiers/lilian/), lues dans les pages HTML d'origine.
 * Chaque fiche (article.fiche) et chaque héros de page devient un élément à cocher dans la bibliothèque.
 */
final class FichesLilian
{
    /** Volume => [page, nom de la section dans la bibliothèque]. La V3 vient en premier : c'est la DA validée. */
    public const VOLUMES = [
        'v3' => ['chouzy.html', "Lilian · Vol. 3 · Chou'zy (DA validée)"],
        'v2' => ['chocolaterie.html', 'Lilian · Vol. 2 · La chocolaterie'],
        'v1' => ['index.html', 'Lilian · Vol. 1 · Huit mains'],
    ];

    /** @var array<string, list<array<string, mixed>>>|null */
    private ?array $fiches = null;

    public function __construct(
        #[Autowire('%kernel.project_dir%/public/labo-fichiers/lilian')]
        private readonly string $dossier,
    ) {
    }

    /** @return array<string, list<array<string, mixed>>> volume => fiches, au format des fiches du Catalogue */
    public function parVolume(): array
    {
        if (null !== $this->fiches) {
            return $this->fiches;
        }
        $this->fiches = [];
        foreach (self::VOLUMES as $volume => [$page]) {
            $html = $this->lirePage($volume);
            if (null === $html) {
                continue;
            }
            $dom = new \DOMDocument();
            @$dom->loadHTML('<?xml encoding="utf-8">'.$html);
            $xpath = new \DOMXPath($dom);
            $liste = [];
            if ($xpath->query('//section[contains(concat(" ", @class, " "), " hero") or contains(@class, "hero2")]')->length > 0) {
                $liste[] = $this->fiche($volume, 'heros', 'Héros de la page', 'Haut de la page du labo');
            }
            foreach ($xpath->query('//article[contains(concat(" ", @class, " "), " fiche ")]') as $i => $article) {
                $titre = trim((string) $xpath->evaluate('string(.//h3[1])', $article));
                $section = trim((string) $xpath->evaluate('string(ancestor::section[1]//h2[1])', $article));
                $liste[] = $this->fiche($volume, (string) $i, $titre ?: 'Fiche '.($i + 1), $section);
            }
            $this->fiches[$volume] = $liste;
        }

        return $this->fiches;
    }

    /** @return array<string, array<string, mixed>> code => fiche */
    public function tous(): array
    {
        return array_column(array_merge([], ...array_values($this->parVolume())), null, 'code');
    }

    public function lirePage(string $volume): ?string
    {
        $page = self::VOLUMES[$volume][0] ?? null;

        return null !== $page && is_file($this->dossier.'/'.$page) ? (string) file_get_contents($this->dossier.'/'.$page) : null;
    }

    /** @return array<string, mixed> */
    private function fiche(string $volume, string $piece, string $nom, string $section): array
    {
        return [
            'code' => 'lilian-'.$volume.'-'.$piece,
            'nom' => preg_replace('/\s+/u', ' ', $nom),
            'niveau' => 'lilian-'.$volume,
            'statut' => 'a-valider',
            'composant' => null,
            'role' => 'Original de Lilian. Section : '.preg_replace('/\s+/u', ' ', $section).'.',
            'reglages' => [],
            'volume' => $volume,
            'piece' => $piece,
        ];
    }
}

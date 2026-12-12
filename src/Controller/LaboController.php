<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Labo des maquettes : DA officielle, composants animés de Lilian, écrans Figma et pages préconstruites.
 * Les routes n'existent qu'en environnement dev (env: 'dev'), donc /labo répond 404 en production.
 * Les fichiers bruts (captures, code de Lilian) sont dans public/labo-fichiers/.
 */
#[Route('/labo', env: 'dev')]
final class LaboController extends AbstractController
{
    /** Écrans « zone grands » de Lilian convertis en Twig (templates/labo/zone-grands/). */
    private const ECRANS_ZONE_GRANDS = [
        'catalogue' => 'Catalogue des ateliers · V1',
        'catalogue-v2' => 'Catalogue des ateliers · V2',
        'fiche' => "Fiche d'un atelier · V1",
        'creneaux' => 'Créneaux de la semaine · V1',
        'creneaux-v2' => 'Créneaux · V2',
        'creneaux-v3' => 'Les créneaux qui vous arrangent · V3',
        'resa-1' => 'Réservation · étape 1 sur 3',
        'resa-2' => 'Réservation · étape 2 sur 3',
        'resa-3' => 'Réservation · étape 3 sur 3',
        'confirme' => 'Réservation confirmée · V1',
        'attente' => "Liste d'attente et report · V1",
    ];

    /** Labos de Lilian, copiés tels quels dans public/labo-fichiers/lilian/. */
    private const VOLUMES_LILIAN = [
        'vol1' => ['titre' => 'Vol. 1 · Huit mains', 'page' => 'index.html'],
        'vol2' => ['titre' => 'Vol. 2 · La chocolaterie', 'page' => 'chocolaterie.html'],
        'vol3' => ['titre' => "Vol. 3 · Chou'zy (DA validée)", 'page' => 'chouzy.html'],
    ];

    public function __construct(
        #[Autowire('%kernel.project_dir%/public/labo-fichiers')]
        private readonly string $dossierLabo,
    ) {
    }

    #[Route('', name: 'app_labo')]
    public function index(): Response
    {
        $captures = $this->lireJson('maquettes/lilian/index.json');
        $volumes = [];
        foreach (self::VOLUMES_LILIAN as $cle => $volume) {
            $volumes[$cle] = $volume + ['captures' => $captures[$cle] ?? []];
        }

        return $this->render('labo/index.html.twig', [
            'volumes' => $volumes,
            'ecrans' => self::ECRANS_ZONE_GRANDS,
            'parcours' => $this->parcours(),
        ]);
    }

    #[Route('/maquettes/{slug}', name: 'app_labo_maquettes', requirements: ['slug' => '[a-z0-9-]+'])]
    public function maquettes(string $slug): Response
    {
        $parcours = $this->parcours();
        if (!isset($parcours[$slug])) {
            throw $this->createNotFoundException('Parcours inconnu.');
        }

        return $this->render('labo/maquettes.html.twig', [
            'parcours' => $parcours,
            'slug' => $slug,
            'courant' => $parcours[$slug],
        ]);
    }

    /**
     * L'URL garde le nom de fichier de Lilian (grands-fiche.html) : ses liens et ceux générés par zg.js
     * pointent donc vers les versions Twig.
     */
    #[Route('/zone-grands/grands{ecran}.html', name: 'app_labo_zone_grands', requirements: ['ecran' => '(-[a-z0-9-]+)?'])]
    public function zoneGrands(string $ecran = ''): Response
    {
        $ecran = ltrim($ecran, '-');
        if ('' === $ecran) {
            $ecran = 'sommaire';
        } elseif (!isset(self::ECRANS_ZONE_GRANDS[$ecran])) {
            throw $this->createNotFoundException('Écran inconnu.');
        }

        return $this->render(\sprintf('labo/zone-grands/%s.html.twig', $ecran));
    }

    /**
     * Écrans Figma regroupés par parcours, puis par nom d'écran, avec une colonne par version.
     *
     * @return array<string, array{titre: string, versions: list<string>, ecrans: array<string, array<string, string>>}>
     */
    private function parcours(): array
    {
        $parcours = [];
        foreach ($this->lireJson('maquettes/manifeste.json') as $entree) {
            $slug = strtok($entree['fichier'], '/');
            $parcours[$slug] ??= ['titre' => $entree['parcours'], 'versions' => [], 'ecrans' => []];
            if (!\in_array($entree['version'], $parcours[$slug]['versions'], true)) {
                $parcours[$slug]['versions'][] = $entree['version'];
            }
            $parcours[$slug]['ecrans'][$entree['nom']][$entree['version']] = 'labo-fichiers/maquettes/'.$entree['fichier'];
        }
        ksort($parcours);

        return $parcours;
    }

    private function lireJson(string $chemin): array
    {
        return json_decode(file_get_contents($this->dossierLabo.'/'.$chemin), true, flags: \JSON_THROW_ON_ERROR);
    }
}

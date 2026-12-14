<?php

namespace App\Bibliotheque;

use App\Repository\ActiviteRepository;
use App\Repository\CreneauRepository;
use App\Repository\ProduitRepository;
use App\Repository\RecetteRepository;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

/**
 * Données réelles des blocs de page (prochains cours, grilles, recettes enfants).
 * Un bloc posé par le constructeur choisit sa source par son nom ; il n'a pas besoin d'un contrôleur.
 */
final class DonneesBlocs
{
    public const SOURCES = [
        'prochains_cours' => 'Prochains créneaux ouverts',
        'ateliers' => 'Ateliers du catalogue',
        'ateliers_adultes' => 'Ateliers adultes',
        'recettes' => 'Recettes (adultes)',
        'recettes_enfants' => 'Recettes enfants',
        'produits' => 'Produits de la boutique',
    ];

    public function __construct(
        private readonly CreneauRepository $creneaux,
        private readonly ActiviteRepository $activites,
        private readonly RecetteRepository $recettes,
        private readonly ProduitRepository $produits,
    ) {
    }

    /** @return list<object> */
    #[AsTwigFunction('bloc_donnees')]
    public function donnees(string $source, int $nombre = 3): array
    {
        $liste = match ($source) {
            'prochains_cours' => $this->creneaux->findProchains($nombre),
            'ateliers' => $this->activites->findCatalogue(),
            'ateliers_adultes' => $this->activites->findCatalogue('adulte'),
            'recettes' => $this->recettes->findVisibles(false),
            'recettes_enfants' => $this->recettes->findVisibles(true),
            'produits' => $this->produits->findBoutique(),
            default => [],
        };

        return \array_slice($liste, 0, $nombre);
    }

    /** « sam. 19 déc. · 10 h » ou « sam. 19 déc. · 10 h 30 », sans dépendre de l'extension intl. */
    #[AsTwigFilter('date_courte')]
    public function dateCourte(\DateTimeInterface $date): string
    {
        $jours = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
        $mois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
        $minutes = $date->format('i');

        return \sprintf('%s %s %s · %s h%s', $jours[(int) $date->format('w')], $date->format('j'), $mois[(int) $date->format('n') - 1], $date->format('G'), '00' === $minutes ? '' : ' '.$minutes);
    }
}

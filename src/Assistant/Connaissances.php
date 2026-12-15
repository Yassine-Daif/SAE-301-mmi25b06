<?php

namespace App\Assistant;

use App\Entity\Activite;
use App\Entity\Creneau;
use App\Repository\ActiviteRepository;
use App\Repository\RecetteRepository;
use Symfony\Component\Clock\ClockInterface;

/**
 * Les seules informations que l'assistant reçoit : celles que le site montre déjà à tout le monde.
 * Pas de compte, pas de réservation, pas de donnée d'un visiteur.
 */
final class Connaissances
{
    public function __construct(
        private readonly ActiviteRepository $activites,
        private readonly RecetteRepository $recettes,
        private readonly ClockInterface $horloge,
    ) {
    }

    public function texte(string $univers): string
    {
        $enfants = 'enfants' === $univers;
        $date = $this->formateur("EEEE d MMMM y")->format($this->horloge->now());

        $lignes = [
            "Aujourd'hui, nous sommes le $date.",
            "Chou'zy est un atelier de pâtisserie healthy à Troyes : des desserts moins sucrés, avec des produits bio et locaux.",
            'Adresse : 12 rue de la Pâtisserie, 10000 Troyes.',
            'Ateliers du mardi au samedi, de 9 h 30 à 21 h 30. Fermé le dimanche et le lundi.',
            'Téléphone : 03 25 00 00 00, du mardi au samedi de 10 h à 18 h.',
            'Publics : les 4 et 5 ans viennent en duo avec un parent, les 6 à 11 ans peuvent venir seuls, il y a des ateliers en famille, des ateliers pour adultes. Le mode confort propose des ateliers calmes pour les seniors, où un enfant peut venir avec un grand-parent.',
            'Le mercredi et le samedi, jours sans école, il y a plus d\'ateliers pour les enfants.',
        ];
        if ($enfants) {
            $lignes[] = "Dans l'espace enfants, l'enfant suit des recettes étape par étape et gagne des étoiles (des badges) quand il termine une recette ou un défi de la semaine.";
        } else {
            $lignes[] = 'On peut offrir un atelier avec une carte cadeau : un atelier au choix, ou un montant libre de 49 à 500 €. La boutique vend des ustensiles et des produits à retirer à l\'atelier.';
            $lignes[] = 'Annulation gratuite en général jusqu\'à 48 h avant l\'atelier (le délai exact est sur la page du créneau). Paiement en ligne ou sur place.';
        }

        $lignes[] = '';
        $lignes[] = 'Ateliers :';
        $liste = $enfants ? $this->activites->findPourEnfants() : $this->activites->findCatalogue();
        foreach (\array_slice($liste, 0, 25) as $activite) {
            $lignes[] = '- '.$this->atelier($activite, $enfants);
        }

        $recettes = array_map(static fn ($r) => $r->getTitre(), $this->recettes->findVisibles($enfants));
        if ($recettes) {
            $lignes[] = '';
            $lignes[] = 'Recettes du site : '.implode(', ', \array_slice($recettes, 0, 20)).'.';
        }

        return implode("\n", $lignes);
    }

    private function atelier(Activite $a, bool $enfants): string
    {
        $morceaux = [$a->getTitre(), $a->getPublicLibelle()];
        if ($a->getAgeMin() || $a->getAgeMax()) {
            $morceaux[] = match (true) {
                $a->getAgeMin() && $a->getAgeMax() => sprintf('de %d à %d ans', $a->getAgeMin(), $a->getAgeMax()),
                (bool) $a->getAgeMin() => sprintf('dès %d ans', $a->getAgeMin()),
                default => sprintf('jusqu\'à %d ans', $a->getAgeMax()),
            };
        }
        $morceaux[] = sprintf('%d min', $a->getDureeMinutes());
        if (!$enfants && null !== $a->getPrixMin()) {
            $morceaux[] = 'à partir de '.$this->prix($a->getPrixMin());
        }
        if ($a->isBio()) {
            $morceaux[] = 'bio';
        }
        if ($a->getAllergenes()) {
            $morceaux[] = 'allergènes : '.$a->getAllergenes();
        }
        if ($a->getAccroche()) {
            $morceaux[] = $a->getAccroche();
        }

        $prochains = $a->getCreneauxAVenir();
        usort($prochains, static fn (Creneau $x, Creneau $y) => $x->getDebut() <=> $y->getDebut());
        $dates = array_map(fn (Creneau $c) => $this->formateur("EEEE d MMMM 'à' H'h'mm")->format($c->getDebut())
            .($c->isComplet() ? ' (complet)' : ''), \array_slice($prochains, 0, 3));
        $morceaux[] = $dates ? 'prochaines dates : '.implode(', ', $dates) : 'pas de date prévue pour l\'instant';

        return implode(' ; ', $morceaux);
    }

    private function prix(int $centimes): string
    {
        return 0 === $centimes % 100
            ? intdiv($centimes, 100).' €'
            : number_format($centimes / 100, 2, ',', ' ').' €';
    }

    private function formateur(string $motif): \IntlDateFormatter
    {
        return new \IntlDateFormatter('fr_FR', \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, 'Europe/Paris', null, $motif);
    }
}

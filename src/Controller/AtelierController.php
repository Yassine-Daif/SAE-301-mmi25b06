<?php

namespace App\Controller;

use App\Entity\Activite;
use App\Entity\Creneau;
use App\Repository\ActiviteRepository;
use App\Repository\CreneauRepository;
use App\Repository\ReductionRepository;
use App\Repository\TarifRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Zone grands : catalogue des ateliers, fiche, agenda des créneaux et page des offres. */
final class AtelierController extends AbstractController
{
    /** Filtres « Quand » du catalogue : jour de la semaine (1 = lundi … 7 = dimanche) ou soirée. */
    public const QUAND = [
        'mercredi' => 'Mercredi',
        'samedi' => 'Samedi',
        'soir' => 'Soir en semaine',
        'vacances' => 'Vacances scolaires',
    ];

    #[Route('/ateliers', name: 'app_ateliers')]
    public function catalogue(Request $request, ActiviteRepository $activites): Response
    {
        $public = $this->filtre($request, 'public', Activite::PUBLICS);
        $niveau = $this->filtre($request, 'niveau', Activite::NIVEAUX);
        $quand = \array_key_exists($request->query->getString('quand'), self::QUAND) ? $request->query->getString('quand') : null;

        $liste = $activites->findCatalogue($public, $niveau);
        if ($quand) {
            $liste = array_values(array_filter($liste, fn (Activite $a) => array_filter($a->getCreneauxAVenir(), fn (Creneau $c) => $this->correspond($c, $quand))));
        }
        // Tri « prochaines dates » : les ateliers sans date passent à la fin.
        $prochaineDate = static fn (Activite $a) => ($a->getCreneauxAVenir()[0] ?? null)?->getDebut()->getTimestamp() ?? PHP_INT_MAX;
        usort($liste, static fn (Activite $a, Activite $b) => $prochaineDate($a) <=> $prochaineDate($b));

        return $this->render('atelier/catalogue.html.twig', [
            'activites' => $liste,
            'publics' => Activite::PUBLICS,
            'niveaux' => Activite::NIVEAUX,
            'quands' => self::QUAND,
            'filtres' => ['public' => $public, 'niveau' => $niveau, 'quand' => $quand],
        ]);
    }

    #[Route('/ateliers/{slug}', name: 'app_atelier')]
    public function fiche(#[MapEntity(mapping: ['slug' => 'slug'])] Activite $activite, ReductionRepository $reductions): Response
    {
        if (!$activite->isActif()) {
            throw $this->createNotFoundException();
        }

        return $this->render('atelier/fiche.html.twig', [
            'activite' => $activite,
            'creneaux' => $activite->getCreneauxAVenir(),
            'fratrie' => $reductions->findFratrie(),
        ]);
    }

    /** Agenda de la semaine : les jours en colonnes, les ateliers en blocs (wireframe « Créneaux de la semaine »). */
    #[Route('/creneaux', name: 'app_creneaux')]
    public function creneaux(Request $request, CreneauRepository $creneaux): Response
    {
        try {
            $lundi = new \DateTimeImmutable($request->query->getString('semaine', 'now'));
        } catch (\Exception) {
            $lundi = new \DateTimeImmutable();
        }
        $lundi = $lundi->modify('monday this week')->setTime(0, 0);
        $public = $this->filtre($request, 'public', Activite::PUBLICS);

        $jours = [];
        for ($i = 0; $i < 7; ++$i) {
            $jours[$lundi->modify("+$i days")->format('Y-m-d')] = [];
        }
        // Grille « Quand êtes-vous libre ? » (maquette Créneaux V3) : des cases « jour-moment », ex. 2-soir pour mardi soir.
        $libres = array_values(array_filter($request->query->all('libre'), static fn ($c) => \is_string($c) && preg_match('/^[1-7]-(matin|apres-midi|soir)$/', $c)));
        foreach ($creneaux->findEntre($lundi, $lundi->modify('+7 days'), $public) as $creneau) {
            if ($libres && !\in_array($this->caseDe($creneau), $libres, true)) {
                continue;
            }
            $jours[$creneau->getDebut()->format('Y-m-d')][] = $creneau;
        }

        return $this->render('atelier/creneaux.html.twig', [
            'lundi' => $lundi,
            'jours' => $jours,
            'publics' => Activite::PUBLICS,
            'public' => $public,
            'libres' => $libres,
            'semaine_precedente' => $lundi < new \DateTimeImmutable('monday this week') ? null : $lundi->modify('-7 days'),
        ]);
    }

    #[Route('/offres', name: 'app_offres')]
    public function offres(TarifRepository $tarifs, ReductionRepository $reductions): Response
    {
        return $this->render('atelier/offres.html.twig', [
            'tarifs' => $tarifs->findBy(['actif' => true], ['ordre' => 'ASC']),
            'fratrie' => $reductions->findFratrie(),
        ]);
    }

    /** Ne garde une valeur de filtre que si elle fait partie de la liste autorisée. */
    private function filtre(Request $request, string $nom, array $valeurs): ?string
    {
        $valeur = $request->query->getString($nom);

        return \in_array($valeur, $valeurs, true) ? $valeur : null;
    }

    /** La case de la grille où tombe le début du créneau : jour de la semaine (1 = lundi) et moment de la journée. */
    private function caseDe(Creneau $creneau): string
    {
        $heure = (int) $creneau->getDebut()->format('G');

        return $creneau->getDebut()->format('N').'-'.($heure < 12 ? 'matin' : ($heure < 18 ? 'apres-midi' : 'soir'));
    }

    private function correspond(Creneau $creneau, string $quand): bool
    {
        $jour = (int) $creneau->getDebut()->format('N');
        $heure = (int) $creneau->getDebut()->format('G');

        return match ($quand) {
            'mercredi' => 3 === $jour,
            'samedi' => 6 === $jour,
            'soir' => $jour <= 5 && $heure >= 18,
            // Simplification : un créneau de plusieurs jours (stage) est un créneau de vacances.
            'vacances' => $creneau->getFin()->format('Y-m-d') !== $creneau->getDebut()->format('Y-m-d'),
            default => true,
        };
    }
}

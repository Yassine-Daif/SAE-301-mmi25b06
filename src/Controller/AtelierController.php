<?php

namespace App\Controller;

use App\Entity\Activite;
use App\Entity\Creneau;
use App\Repository\ActiviteRepository;
use App\Repository\CreneauRepository;
use App\Repository\ReductionRepository;
use App\Repository\TarifRepository;
use App\Validator\CreneauCoherentValidator;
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

    /**
     * Catalogue (maquette « Catalogue des ateliers V1 ») : filtres en cases à cocher, une carte par atelier.
     * Le filtrage se fait aussi dans le navigateur (filtre_ateliers) ; le serveur le refait quand JavaScript manque.
     */
    #[Route('/ateliers', name: 'app_ateliers')]
    public function catalogue(Request $request, ActiviteRepository $activites): Response
    {
        $tous = $activites->findCatalogue(null, null);
        // Tri « prochaines dates » : les ateliers sans date passent à la fin.
        $prochaineDate = static fn (Activite $a) => ($a->getCreneauxAVenir()[0] ?? null)?->getDebut()->getTimestamp() ?? PHP_INT_MAX;
        usort($tous, static fn (Activite $a, Activite $b) => $prochaineDate($a) <=> $prochaineDate($b));

        $quandDe = fn (Activite $a) => array_keys(array_filter(self::QUAND, fn (string $l, string $q) => (bool) array_filter($a->getCreneauxAVenir(), fn (Creneau $c) => $this->correspond($c, $q)), \ARRAY_FILTER_USE_BOTH));
        $groupes = [
            'public' => ['titre' => 'Pour qui', 'choix' => array_flip(Activite::PUBLICS), 'de' => static fn (Activite $a) => [$a->getPublic()]],
            'quand' => ['titre' => 'Quand', 'choix' => self::QUAND, 'de' => $quandDe],
            'niveau' => ['titre' => 'Niveau', 'choix' => array_flip(Activite::NIVEAUX), 'de' => static fn (Activite $a) => [$a->getNiveau()]],
        ];
        $cartes = array_map(static fn (Activite $a) => ['activite' => $a] + array_map(static fn (array $g) => ($g['de'])($a), $groupes), $tous);

        $coches = [];
        foreach ($groupes as $nom => $g) {
            $coches[$nom] = array_values(array_intersect((array) ($request->query->all()[$nom] ?? []), array_keys($g['choix'])));
            foreach ($g['choix'] as $valeur => $libelle) {
                $groupes[$nom]['nombres'][$valeur] = \count(array_filter($cartes, static fn (array $c) => \in_array($valeur, $c[$nom], true)));
            }
        }
        $visibles = array_filter($cartes, static fn (array $c) => !array_filter(array_keys($groupes), static fn (string $nom) => $coches[$nom] && !array_intersect($coches[$nom], $c[$nom])));

        return $this->render('atelier/catalogue.html.twig', [
            'cartes' => $cartes,
            'visibles' => array_keys($visibles),
            'groupes' => $groupes,
            'coches' => $coches,
        ]);
    }

    #[Route('/ateliers/{slug}', name: 'app_atelier')]
    public function fiche(#[MapEntity(mapping: ['slug' => 'slug'])] Activite $activite, ReductionRepository $reductions, Request $request): Response
    {
        if (!$activite->isActif()) {
            throw $this->createNotFoundException();
        }
        $creneaux = $activite->getCreneauxAVenir();
        // Arrivée depuis un créneau précis (page Créneaux, accueil, recette) : la fiche met ce créneau en avant.
        $id = $request->query->getInt('creneau');
        $choisi = null;
        foreach ($creneaux as $creneau) {
            if ($creneau->getId() === $id) {
                $choisi = $creneau;
            }
        }

        return $this->render('atelier/fiche.html.twig', [
            'activite' => $activite,
            'creneaux' => $creneaux,
            'choisi' => $choisi,
            'fratrie' => $reductions->findFratrie(),
        ]);
    }

    /**
     * Créneaux de la semaine (maquette « Créneaux V2 ») : une barre des sept jours, puis une liste par jour,
     * plus simple à lire et plus accessible au lecteur d'écran qu'une grille.
     */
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
        // L'atelier est ouvert du mardi au samedi : la semaine affichée a cinq colonnes.
        for ($i = 1; $i <= 5; ++$i) {
            $jours[$lundi->modify("+$i days")->format('Y-m-d')] = [];
        }
        foreach ($creneaux->findEntre($lundi->modify('+1 day'), $lundi->modify('+6 days'), $public) as $creneau) {
            $jours[$creneau->getDebut()->format('Y-m-d')][] = $creneau;
        }

        return $this->render('atelier/creneaux.html.twig', [
            'lundi' => $lundi,
            'jours' => $jours,
            'feries' => array_values(array_filter(array_keys($jours), static fn (string $jour) => CreneauCoherentValidator::estFerie(new \DateTimeImmutable($jour)))),
            'public' => $public,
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

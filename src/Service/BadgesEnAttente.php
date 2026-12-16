<?php

namespace App\Service;

use App\Entity\Badge;
use App\Entity\Profil;
use App\Entity\Recette;
use App\Repository\BadgeRepository;
use App\Repository\RecetteRepository;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Ce qu'un enfant sans profil a réussi pendant sa visite : les recettes terminées et les défis relevés, gardés en session.
 * Les badges qu'il aurait gagnés en découlent. Quand un parent lui crée un profil, tout lui est donné.
 */
final class BadgesEnAttente
{
    public const SESSION = 'badges_en_attente';
    /** Le parent vient du bouton de la zone enfants : après l'ajout du profil, on y retourne. */
    public const RETOUR_ZONE = 'retour_zone_enfants';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly RecetteRepository $recettes,
        private readonly BadgeRepository $badges,
        private readonly BadgeService $badgeService,
    ) {
    }

    /** @return list<Badge> les badges que cette recette ajoute */
    public function recetteTerminee(Recette $recette): array
    {
        return $this->noter('recettes', $recette->getId());
    }

    /** @return list<Badge> */
    public function defiReussi(Badge $badge): array
    {
        return $this->noter('defis', $badge->getId());
    }

    /** @return list<Badge> les badges gagnés pendant la visite, sans doublon */
    public function badges(): array
    {
        $etat = $this->etat();
        $gagnes = [];
        $recettes = $etat['recettes'] ? $this->recettes->findBy(['id' => $etat['recettes']]) : [];
        foreach ($recettes as $recette) {
            if ($recette->getBadge()) {
                $gagnes[$recette->getBadge()->getId()] = $recette->getBadge();
            }
        }
        foreach ($this->badges->findBy(['type' => 'progression']) as $badge) {
            if (null !== $badge->getSeuilRecettes() && \count($recettes) >= $badge->getSeuilRecettes()) {
                $gagnes[$badge->getId()] = $badge;
            }
        }
        foreach ($etat['defis'] ? $this->badges->findBy(['id' => $etat['defis']]) : [] as $badge) {
            $gagnes[$badge->getId()] = $badge;
        }

        return array_values($gagnes);
    }

    /** @return list<Badge> les badges que le profil reçoit */
    public function donnerA(Profil $profil): array
    {
        $etat = $this->etat();
        $this->requestStack->getSession()->remove(self::SESSION);
        $gagnes = [];
        foreach ($etat['recettes'] ? $this->recettes->findBy(['id' => $etat['recettes']]) : [] as $recette) {
            array_push($gagnes, ...$this->badgeService->recetteTerminee($profil, $recette));
        }
        foreach ($etat['defis'] ? $this->badges->findBy(['id' => $etat['defis']]) : [] as $badge) {
            array_push($gagnes, ...$this->badgeService->defiReussi($profil, $badge));
        }

        return $gagnes;
    }

    /** @return list<Badge> */
    private function noter(string $cle, int $id): array
    {
        $avant = array_map(static fn (Badge $b) => $b->getId(), $this->badges());
        $etat = $this->etat();
        $etat[$cle] = array_values(array_unique([...$etat[$cle], $id]));
        $this->requestStack->getSession()->set(self::SESSION, $etat);

        return array_values(array_filter($this->badges(), static fn (Badge $b) => !\in_array($b->getId(), $avant, true)));
    }

    /** @return array{recettes: list<int>, defis: list<int>} */
    private function etat(): array
    {
        return $this->requestStack->getSession()->get(self::SESSION, []) + ['recettes' => [], 'defis' => []];
    }
}

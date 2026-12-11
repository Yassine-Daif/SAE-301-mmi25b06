<?php

namespace App\Service;

use App\Entity\Badge;
use App\Entity\BadgeObtenu;
use App\Entity\Profil;
use App\Entity\Recette;
use App\Entity\RecetteTerminee;
use App\Repository\BadgeRepository;
use Doctrine\ORM\EntityManagerInterface;

/** Donne les badges aux enfants : recette terminée, défi réussi, nombre de recettes atteint. */
final class BadgeService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly BadgeRepository $badges,
    ) {
    }

    /** @return list<Badge> les badges gagnés à l'instant */
    public function recetteTerminee(Profil $profil, Recette $recette): array
    {
        $profil->addRecetteTerminee($terminee = (new RecetteTerminee())->setRecette($recette));
        $this->em->persist($terminee);
        $nouveaux = [];
        if ($recette->getBadge()) {
            $nouveaux[] = $recette->getBadge();
        }
        // Badges de progression : nombre de recettes DIFFÉRENTES terminées.
        $differentes = \count(array_unique(array_map(static fn (RecetteTerminee $r) => $r->getRecette()->getId(), $profil->getRecettesTerminees()->toArray())));
        foreach ($this->badges->findBy(['type' => 'progression']) as $badge) {
            if (null !== $badge->getSeuilRecettes() && $differentes >= $badge->getSeuilRecettes()) {
                $nouveaux[] = $badge;
            }
        }

        return $this->donner($profil, $nouveaux);
    }

    /** @return list<Badge> */
    public function defiReussi(Profil $profil, Badge $badge): array
    {
        return $this->donner($profil, [$badge]);
    }

    /**
     * @param list<Badge> $badges
     *
     * @return list<Badge> ceux que l'enfant n'avait pas encore
     */
    private function donner(Profil $profil, array $badges): array
    {
        $gagnes = [];
        foreach ($badges as $badge) {
            if (!$profil->aLeBadge($badge) && !\in_array($badge, $gagnes, true)) {
                $profil->addBadgeObtenu($obtenu = (new BadgeObtenu())->setBadge($badge));
                $this->em->persist($obtenu);
                $gagnes[] = $badge;
            }
        }
        $this->em->flush();

        return $gagnes;
    }
}

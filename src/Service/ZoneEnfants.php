<?php

namespace App\Service;

use App\Entity\Profil;
use App\Entity\Utilisateur;
use App\Repository\ProfilRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * État de la zone enfants, gardé en session :
 *  - le profil de l'enfant qui cuisine (ou aucun pour un invité, sans compte) ;
 *  - le mode : « duo » (4-5 ans, avec un adulte) ou « apprenti » (6-11 ans).
 * Quand un parent connecté a un code parent, la zone est verrouillée (voir VerrouZoneEnfants).
 */
final class ZoneEnfants
{
    public const SESSION = 'zone_enfants';
    public const MODE_DUO = 'duo';
    public const MODE_APPRENTI = 'apprenti';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ProfilRepository $profils,
        private readonly Security $security,
    ) {
    }

    public function entrer(?Profil $profil, ?string $mode = null): void
    {
        $this->requestStack->getSession()->set(self::SESSION, [
            'profil' => $profil?->getId(),
            'mode' => $profil ? $profil->getModeEnfant() : (self::MODE_DUO === $mode ? self::MODE_DUO : self::MODE_APPRENTI),
        ]);
    }

    /** L'enfant passe de « à deux » à « tout seul » (ou l'inverse) sans quitter la zone. */
    public function changerMode(string $mode): void
    {
        $zone = $this->requestStack->getSession()->get(self::SESSION);
        if (null !== $zone) {
            $zone['mode'] = self::MODE_DUO === $mode ? self::MODE_DUO : self::MODE_APPRENTI;
            $this->requestStack->getSession()->set(self::SESSION, $zone);
        }
    }

    public function quitter(): void
    {
        $this->requestStack->getSession()->remove(self::SESSION);
    }

    public function isActive(): bool
    {
        return $this->requestStack->getSession()->has(self::SESSION);
    }

    /** Verrouillée = il faut le code parent pour sortir. Un invité (sans compte) sort librement. */
    public function isVerrouillee(): bool
    {
        $utilisateur = $this->security->getUser();

        return $this->isActive() && $utilisateur instanceof Utilisateur && null !== $utilisateur->getCodeParent();
    }

    /** Profil de l'enfant, seulement s'il appartient au compte connecté. */
    public function profil(): ?Profil
    {
        $id = $this->requestStack->getSession()->get(self::SESSION)['profil'] ?? null;
        $profil = $id ? $this->profils->find($id) : null;

        return $profil && $profil->getUtilisateur() === $this->security->getUser() ? $profil : null;
    }

    public function mode(): string
    {
        return $this->requestStack->getSession()->get(self::SESSION)['mode'] ?? self::MODE_APPRENTI;
    }
}

<?php

namespace App\EventListener;

use App\Service\ZoneEnfants;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Tant qu'un enfant est dans sa zone (et que le compte a un code parent), toute page hors de /enfants
 * renvoie vers « Quitter », qui demande le code. L'enfant ne peut donc pas aller sur la boutique,
 * le compte ou la déconnexion en tapant une adresse.
 */
#[AsEventListener]
final class VerrouZoneEnfants
{
    public function __construct(
        private readonly ZoneEnfants $zone,
        private readonly UrlGeneratorInterface $urls,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        // /_wdt et /_profiler : barre de debug en dev. /assets : fichiers servis par AssetMapper en dev.
        if (!$event->isMainRequest() || !$request->hasPreviousSession()
            || preg_match('#^/(enfants|_wdt|_profiler|assets)(/|$)#', $request->getPathInfo())) {
            return;
        }
        if ($this->zone->isVerrouillee()) {
            $event->setResponse(new RedirectResponse($this->urls->generate('app_enfants_quitter')));
        }
    }
}

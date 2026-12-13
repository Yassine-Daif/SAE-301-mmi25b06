<?php

namespace App\EventListener;

use App\Bibliotheque\PagesDuSite;
use App\Controller\PageConstruiteController;
use App\Repository\PageRepository;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Quand une page construite est publiée pour une route du site (PagesDuSite::ROUTES),
 * la route l'affiche à la place de l'ancien gabarit. Dépublier la page rend l'ancienne version.
 * Priorité 16 : après le routeur (32), qui a déjà trouvé la route.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 16)]
final class PageConstruiteListener
{
    public function __construct(private readonly PageRepository $pages)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $slug = PagesDuSite::ROUTES[$request->attributes->get('_route')] ?? null;
        if (!$event->isMainRequest() || null === $slug || !$request->isMethodSafe()) {
            return;
        }
        if (null !== $this->pages->findOneBy(['slug' => $slug, 'publiee' => true])) {
            $request->attributes->set('_controller', PageConstruiteController::class);
            $request->attributes->set('slug', $slug);
        }
    }
}

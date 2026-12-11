<?php

namespace App\Twig;

use App\Service\Confort;
use App\Service\PanierService;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

/** Filtres et fonctions Twig propres à Chou'zy. */
final class AppExtension
{
    public function __construct(
        private readonly Confort $confort,
        private readonly PanierService $panier,
        private readonly RequestStack $requestStack,
    ) {
    }

    /** {{ 4800|prix }} → « 48 € » ; {{ 1290|prix }} → « 12,90 € » (les prix sont stockés en centimes). */
    #[AsTwigFilter('prix')]
    public function prix(?int $centimes): string
    {
        if (null === $centimes) {
            return '';
        }
        $decimales = 0 === $centimes % 100 ? 0 : 2;

        return number_format($centimes / 100, $decimales, ',', "\u{202F}").' €';
    }

    /** {{ 90|duree }} → « 1 h 30 ». */
    #[AsTwigFilter('duree')]
    public function duree(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return match (true) {
            0 === $h => $m.' min',
            0 === $m => $h.' h',
            default => \sprintf('%d h %02d', $h, $m),
        };
    }

    /** @return array{actif: bool, taille: int, contraste: bool} */
    #[AsTwigFunction('confort')]
    public function confort(): array
    {
        return $this->confort->reglages();
    }

    #[AsTwigFunction('panier_nombre')]
    public function panierNombre(): int
    {
        $request = $this->requestStack->getCurrentRequest();

        // Ne démarre pas de session juste pour afficher 0.
        return $request?->hasPreviousSession() ? $this->panier->nombreArticles() : 0;
    }
}

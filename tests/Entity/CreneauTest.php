<?php

namespace App\Tests\Entity;

use App\Entity\Activite;
use App\Entity\Creneau;
use PHPUnit\Framework\TestCase;

final class CreneauTest extends TestCase
{
    /** Un atelier réservé aux adultes (0 enfant accepté) et vide n'est pas complet. */
    public function testAtelierAdulteVideNestPasComplet(): void
    {
        $creneau = (new Creneau())
            ->setActivite((new Activite())->setActif(true))
            ->setDebut(new \DateTimeImmutable('+3 days 19:00'))
            ->setFin(new \DateTimeImmutable('+3 days 21:00'))
            ->setCapacite(10)
            ->setEnfantsMax(0);

        self::assertSame(10, $creneau->getPlacesRestantes());
        self::assertFalse($creneau->isComplet());
        self::assertFalse($creneau->isPresqueComplet());
    }
}

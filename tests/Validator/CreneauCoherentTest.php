<?php

namespace App\Tests\Validator;

use App\Entity\Activite;
use App\Entity\Creneau;
use App\Validator\CreneauCoherentValidator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class CreneauCoherentTest extends KernelTestCase
{
    private function creneau(string $debut, int $minutes = 90): Creneau
    {
        $activite = static::getContainer()->get(EntityManagerInterface::class)->getRepository(Activite::class)->findOneBy([]);
        $d = new \DateTimeImmutable($debut);

        return (new Creneau())->setActivite($activite)->setDebut($d)->setFin($d->modify("+$minutes minutes"))->setCapacite(8);
    }

    private function messages(Creneau $creneau): string
    {
        return implode(' ', array_map(static fn ($v) => $v->getMessage(), iterator_to_array(static::getContainer()->get(ValidatorInterface::class)->validate($creneau))));
    }

    public function testJourFermeRefuse(): void
    {
        self::assertStringContainsString('fermé le dimanche et le lundi', $this->messages($this->creneau('sunday next week 10:00')));
        self::assertStringContainsString('fermé le dimanche et le lundi', $this->messages($this->creneau('monday next week 10:00')));
    }

    public function testJoursFeries(): void
    {
        self::assertTrue(CreneauCoherentValidator::estFerie(new \DateTimeImmutable('2026-12-25')));
        self::assertTrue(CreneauCoherentValidator::estFerie(new \DateTimeImmutable('2027-03-29'))); // lundi de Pâques 2027
        self::assertTrue(CreneauCoherentValidator::estFerie(new \DateTimeImmutable('2027-05-06'))); // Ascension 2027
        self::assertFalse(CreneauCoherentValidator::estFerie(new \DateTimeImmutable('2026-12-24')));
    }

    public function testHorsHorairesRefuse(): void
    {
        self::assertStringContainsString('9 h 30 et 21 h 30', $this->messages($this->creneau('tuesday next week 21:00')));
        self::assertStringContainsString('9 h 30 et 21 h 30', $this->messages($this->creneau('tuesday next week 08:00')));
    }

    public function testChevauchementRefuse(): void
    {
        // Les fixtures placent les cookies géants chaque mercredi à 14 h pendant trois semaines.
        $mercredi = new \DateTimeImmutable('wednesday this week');
        if ($mercredi < new \DateTimeImmutable('today')) {
            $mercredi = $mercredi->modify('+7 days');
        }
        $mercredi = $mercredi->modify('+7 days');
        self::assertStringContainsString('chevauche', $this->messages($this->creneau($mercredi->format('Y-m-d').' 14:30', 60)));
        self::assertStringNotContainsString('chevauche', $this->messages($this->creneau($mercredi->format('Y-m-d').' 10:00', 60)));
    }

    public function testUnStageOccupeChaqueMatineeSeulement(): void
    {
        $stage = $this->creneau('tuesday next week 09:30', 180);
        $stage->setFin($stage->getDebut()->modify('+2 days +3 hours'));
        $plages = CreneauCoherentValidator::plages($stage);
        self::assertCount(3, $plages);
        self::assertSame('12:30', $plages[2][1]->format('H:i'));
        self::assertNull(CreneauCoherentValidator::chevauche($this->creneau('wednesday next week 14:00'), [$stage]));
        self::assertNotNull(CreneauCoherentValidator::chevauche($this->creneau('wednesday next week 11:00'), [$stage]));
    }
}

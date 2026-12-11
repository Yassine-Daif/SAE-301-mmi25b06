<?php

namespace App\Tests;

use App\Entity\Creneau;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Recrée la base de test (schéma + fixtures de démo) une fois par classe de test.
 * Les tests s'appuient sur les situations des fixtures : créneau presque complet, créneau complet avec liste d'attente…
 */
trait BaseDeDemo
{
    private static bool $baseChargee = false;

    protected static function chargerBase(KernelInterface $kernel): void
    {
        if (self::$baseChargee) {
            return;
        }
        $console = new Application($kernel);
        $console->setAutoExit(false);
        foreach ([
            ['command' => 'doctrine:schema:drop', '--force' => true, '--full-database' => true],
            ['command' => 'doctrine:schema:create'],
            ['command' => 'doctrine:fixtures:load', '--no-interaction' => true],
        ] as $commande) {
            if (0 !== $console->run(new ArrayInput($commande + ['--quiet' => true]), new NullOutput())) {
                throw new \RuntimeException('Échec de '.$commande['command']);
            }
        }
        self::$baseChargee = true;
    }

    protected static function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    protected static function utilisateur(string $email): Utilisateur
    {
        return self::em()->getRepository(Utilisateur::class)->findOneBy(['email' => $email]);
    }

    /** Mercredi 14 h, atelier cookies : 6 places prises sur 8 (repéré par la remarque de Sophie). */
    protected static function creneauPresqueComplet(): Creneau
    {
        return self::em()->getRepository(Reservation::class)->findOneBy(['remarques' => 'Allergie aux noix'])->getCreneau();
    }

    /** Mercredi 16 h, atelier cookies : complet, Martine puis Lucas en liste d'attente. */
    protected static function creneauComplet(): Creneau
    {
        return self::em()->getRepository(Reservation::class)->findOneBy(['utilisateur' => self::utilisateur('martine@exemple.fr'), 'statut' => Reservation::STATUT_LISTE_ATTENTE])->getCreneau();
    }
}

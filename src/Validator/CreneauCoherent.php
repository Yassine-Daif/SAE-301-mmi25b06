<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

/**
 * Un créneau doit tenir dans les horaires de l'atelier (du mardi au samedi, de 9 h 30 à 21 h 30)
 * et ne pas chevaucher un autre créneau, car il n'y a qu'un seul atelier.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class CreneauCoherent extends Constraint
{
    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}

<?php

namespace App\Form;

use Symfony\Component\Validator\Constraints as Assert;

/** Règle des mots de passe du site (inscription et « Mes informations ») : la page l'affiche aussi en liste à cocher. */
final class RegleMotDePasse
{
    /** @return list<Assert\Constraint> */
    public static function contraintes(): array
    {
        return [
            new Assert\Length(min: 10, max: 4096, minMessage: 'Le mot de passe doit faire au moins {{ limit }} caractères.'),
            new Assert\Regex('/\p{Lu}/u', message: 'Le mot de passe doit contenir une majuscule.'),
            new Assert\Regex('/\d/', message: 'Le mot de passe doit contenir un chiffre.'),
        ];
    }
}

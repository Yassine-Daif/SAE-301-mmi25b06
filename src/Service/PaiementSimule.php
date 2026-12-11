<?php

namespace App\Service;

/**
 * Paiement SIMULÉ (le sujet le permet) : aucun appel à une banque, aucun numéro de carte enregistré.
 * Le formulaire (PaiementType) vérifie le format : 16 chiffres valides (clé de Luhn), date future, code à 3 chiffres.
 * Ici on décide seulement si la « banque » accepte. Pour tester un refus en démo :
 * la carte 4000 0000 0000 0002 est toujours refusée.
 */
final class PaiementSimule
{
    public const CARTE_REFUSEE = '4000000000000002';
    public const CARTE_TEST = '4242 4242 4242 4242';

    public function autoriser(string $numeroCarte, int $montant): bool
    {
        $numero = preg_replace('/\D/', '', $numeroCarte);

        return $montant >= 0 && self::CARTE_REFUSEE !== $numero;
    }
}

<?php

namespace App\Service;

/**
 * Numéros lisibles donnés aux clients : RES-2026-7K3F9Q (réservation), CMD-… (commande), CHZ-… (carte cadeau).
 * Tirés au hasard plutôt que dérivés de l'id : on ne devine pas le nombre de commandes,
 * et on connaît le numéro avant l'enregistrement. La colonne est unique en base par sécurité.
 */
final class Numerotation
{
    /** Sans 0/O ni 1/I pour éviter les confusions à la lecture. */
    private const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public function nouveau(string $prefixe, int $longueur = 6): string
    {
        $code = '';
        for ($i = 0; $i < $longueur; ++$i) {
            $code .= self::ALPHABET[random_int(0, \strlen(self::ALPHABET) - 1)];
        }

        return $prefixe.'-'.date('Y').'-'.$code;
    }
}

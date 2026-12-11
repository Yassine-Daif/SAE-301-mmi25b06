<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mode confort (bouton « Aa ») : réglages d'affichage rangés dans des cookies,
 * donc gardés d'une visite à l'autre sans compte. Le layout ajoute des classes sur <body>
 * et la feuille de style agrandit textes et boutons : les pages restent les mêmes.
 */
final class Confort
{
    public const TAILLES = [100, 125, 150, 200];

    private const COOKIE_ACTIF = 'confort';
    private const COOKIE_TAILLE = 'confort_taille';
    private const COOKIE_CONTRASTE = 'confort_contraste';

    public function __construct(private readonly RequestStack $requestStack)
    {
    }

    /** @return array{actif: bool, taille: int, contraste: bool} */
    public function reglages(?Request $request = null): array
    {
        $cookies = ($request ?? $this->requestStack->getCurrentRequest())?->cookies;
        $taille = (int) $cookies?->get(self::COOKIE_TAILLE, 100);

        return [
            'actif' => '1' === $cookies?->get(self::COOKIE_ACTIF),
            'taille' => \in_array($taille, self::TAILLES, true) ? $taille : 100,
            'contraste' => '1' === $cookies?->get(self::COOKIE_CONTRASTE),
        ];
    }

    public function enregistrer(Response $response, bool $actif, int $taille = 100, bool $contraste = false): void
    {
        $expire = new \DateTimeImmutable('+1 year');
        foreach ([
            self::COOKIE_ACTIF => $actif ? '1' : '0',
            self::COOKIE_TAILLE => (string) (\in_array($taille, self::TAILLES, true) ? $taille : 100),
            self::COOKIE_CONTRASTE => $contraste ? '1' : '0',
        ] as $nom => $valeur) {
            $response->headers->setCookie(Cookie::create($nom, $valeur, $expire)->withSameSite('lax'));
        }
    }
}

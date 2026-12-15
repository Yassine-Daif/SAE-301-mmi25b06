<?php

namespace App\Tests\Twig;

use App\Twig\AppExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Sans image du gérant, la photo choisie montre ce que dit le titre. */
final class PhotoTest extends KernelTestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function titres(): iterable
    {
        yield 'cookies' => ['Cookies géants aux pommes', 'ph-cookies'];
        yield 'bûche' => ['Bûche moins sucrée', 'ph-buche'];
        yield 'truffes' => ['Truffes express du soir', 'ph-truffes'];
        yield 'truffes recette' => ['Truffes dattes et cacao', 'ph-truffes'];
        yield 'noël' => ['Stage de Noël', 'ph-noel'];
        yield 'grands-parents' => ['Grands-parents et petits-enfants', 'ph-grands-parents'];
        yield 'diététicienne' => ['Soirée avec une diététicienne', 'ph-atelier-adultes'];
        yield 'muffins banane' => ['Muffins à la banane', 'ph-muffins'];
        yield 'muffins arc-en-ciel' => ['Muffins arc-en-ciel', 'ph-muffins-arc-en-ciel'];
        yield 'duo' => ['Petits chefs en duo', 'ph-duo-maman'];
        yield 'tarte' => ['Tarte en famille', 'ph-tarte-pommes'];
    }

    #[DataProvider('titres')]
    public function testLaPhotoCorrespondAuTitre(string $titre, string $photo): void
    {
        $url = self::getContainer()->get(AppExtension::class)->photo($titre);

        self::assertMatchesRegularExpression('#/'.$photo.'-[\w-]{7}\.jpg$#', $url);
        self::assertFileExists(\dirname(__DIR__, 2).'/assets/images/cz/'.$photo.'.jpg');
    }
}

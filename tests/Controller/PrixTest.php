<?php

namespace App\Tests\Controller;

use App\Tests\BaseDeDemo;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Les prix du site sont ceux du dossier (Google Doc « SAE WS301 ») et de la présentation orale.
 * Un prix changé ici doit l'être aussi dans ces deux documents.
 */
final class PrixTest extends WebTestCase
{
    use BaseDeDemo;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::chargerBase(self::$kernel);
    }

    private function texte(string $url): string
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();

        return preg_replace('/\s+/u', ' ', $crawler->filter('main')->text());
    }

    public function testLaPageDesOffresAfficheLesPrixDuDossier(): void
    {
        $offres = $this->texte('/offres');

        foreach (['48 €', '252 €', '42 €', '60 €', '85 €', '75 €', '140 €', '340 €', '59 €', '135 €', 'dès 49 €'] as $prix) {
            self::assertStringContainsString($prix, $offres, "$prix manque sur /offres");
        }
        // Anciens prix : Duo 4-5 ans à 52 €, carte cadeau dès 25 €.
        self::assertDoesNotMatchRegularExpression('/(?<!\d)52 €/u', $offres);
        self::assertDoesNotMatchRegularExpression('/(?<!\d)25 €/u', $offres);
    }

    public function testLaCarteCadeauCommenceA49Euros(): void
    {
        $crawler = $this->client->request('GET', '/offrir');

        self::assertSame('49', $crawler->filter('[name="offrir[montantLibre]"]')->attr('min'));
    }
}

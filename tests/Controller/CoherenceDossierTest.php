<?php

namespace App\Tests\Controller;

use App\Entity\Activite;
use App\Entity\Creneau;
use App\Tests\BaseDeDemo;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Le site doit dire la même chose que le dossier SAE 301 : l'atelier express dure 1 h,
 * l'atelier est fermé le lundi et le vendredi sert aux préparations, le Duo 6-11 ans s'appelle Duo.
 */
final class CoherenceDossierTest extends WebTestCase
{
    use BaseDeDemo;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::chargerBase(self::$kernel);
    }

    public function testLAtelierExpressDureUneHeure(): void
    {
        $express = self::em()->getRepository(Activite::class)->findOneBy(['titre' => 'Truffes express du soir']);

        self::assertSame(60, $express->getDureeMinutes());
    }

    public function testAucunCreneauLeLundiNiLeVendredi(): void
    {
        foreach (self::em()->getRepository(Creneau::class)->findAll() as $creneau) {
            self::assertNotContains(
                $creneau->getDebut()->format('N'),
                ['1', '5'],
                sprintf('%s le %s', $creneau->getActivite()->getTitre(), $creneau->getDebut()->format('l d/m H:i')),
            );
        }
    }

    public function testLeVendrediLaPageDesCreneauxExpliqueLaPreparation(): void
    {
        $this->client->request('GET', '/creneaux');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.semaine__preparation', 'Jour de préparation');
    }

    public function testLaSerieDeCreneauxNeProposePasLeVendredi(): void
    {
        $this->client->loginUser(self::utilisateur('gerant@chouzy.fr'));
        $this->client->request('GET', '/admin/creneau/serie');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextNotContains('form', 'Vendredi');
    }

    public function testLaCarteDuDuoParentEnfantPorteLeNomDuComparatif(): void
    {
        $crawler = $this->client->request('GET', '/offres');
        self::assertResponseIsSuccessful();
        $main = $crawler->filter('main')->text();

        self::assertStringNotContainsString('En famille', $main);
        self::assertSelectorTextContains('main', 'Duo parent + enfant');
    }
}

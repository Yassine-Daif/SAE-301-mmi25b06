<?php

namespace App\Tests\Controller;

use App\Entity\Activite;
use App\Tests\BaseDeDemo;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Un créneau cliqué (page Créneaux, accueil, recette) reste celui que la fiche propose de réserver. */
final class CreneauChoisiTest extends WebTestCase
{
    use BaseDeDemo;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::chargerBase(self::$kernel);
    }

    public function testLaFicheMetLeCreneauChoisiEnAvant(): void
    {
        $activite = $this->activiteAvecPlusieursDates();
        $creneaux = $activite->getCreneauxAVenir();
        $choisi = $creneaux[1];

        $crawler = $this->client->request('GET', '/ateliers/'.$activite->getSlug().'?creneau='.$choisi->getId());
        self::assertSelectorTextContains('#titre-reserver', 'Votre créneau');
        self::assertCount(1, $crawler->filter('.page-creneau--choisi'));
        self::assertSelectorTextContains('.page-creneau--choisi', 'Le créneau que vous avez choisi');
        // Un seul bouton « Réserver ce créneau », celui de la date choisie ; les autres dates sont repliées.
        self::assertCount(1, $crawler->filter('#reserver a:contains("Réserver ce créneau")'));
        self::assertStringEndsWith('/creneau/'.$choisi->getId(), $crawler->filter('.page-creneau--choisi a')->attr('href'));
        self::assertSelectorTextContains('.page-creneaux__autres summary', 'Choisir une autre date ('.(\count($creneaux) - 1).')');
    }

    public function testSansCreneauChoisiAucunNestMisEnAvant(): void
    {
        $activite = $this->activiteAvecPlusieursDates();
        $crawler = $this->client->request('GET', '/ateliers/'.$activite->getSlug().'?creneau=999999');
        self::assertSelectorTextContains('#titre-reserver', 'Choisissez un créneau');
        self::assertCount(0, $crawler->filter('.page-creneau--choisi'));
        self::assertCount(0, $crawler->filter('#reserver a:contains("Réserver ce créneau")'));
    }

    public function testLaPageCreneauxTransmetLeCreneau(): void
    {
        $crawler = $this->client->request('GET', '/creneaux');
        $lien = $crawler->filter('a.creneau[href*="/ateliers/"]')->first()->attr('href');
        self::assertMatchesRegularExpression('#^/ateliers/[a-z0-9-]+\?creneau=\d+\#reserver$#', $lien);
    }

    private function activiteAvecPlusieursDates(): Activite
    {
        foreach (self::em()->getRepository(Activite::class)->findBy(['actif' => true]) as $activite) {
            $reservables = array_filter($activite->getCreneauxAVenir(), static fn ($c) => $c->isReservable() && !$c->isComplet());
            if (\count($activite->getCreneauxAVenir()) >= 3 && \count($reservables) === \count($activite->getCreneauxAVenir())) {
                return $activite;
            }
        }
        self::fail('Aucun atelier de démo avec trois dates libres.');
    }
}

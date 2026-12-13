<?php

namespace App\Tests\Controller;

use App\Entity\Page;
use App\Tests\BaseDeDemo;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Constructeur de pages : créer une page, y poser des blocs, la publier, puis la voir en ligne. */
final class ConstructeurTest extends WebTestCase
{
    use BaseDeDemo;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::chargerBase(self::$kernel);
    }

    public function testReserveAuxAdministrateurs(): void
    {
        $this->client->request('GET', '/admin/constructeur');
        self::assertResponseRedirects();
    }

    public function testCreerRemplirEtPublierUnePage(): void
    {
        $this->client->loginUser(self::utilisateur('gerant@chouzy.fr'));
        $crawler = $this->client->request('GET', '/admin/constructeur');
        self::assertResponseIsSuccessful();

        $this->client->submit($crawler->selectButton('Créer la page')->form(['titre' => 'Atelier de Noël', 'slug' => 'atelier-noel', 'univers' => 'adultes', 'refait' => 'app_contact']));
        $crawler = $this->client->followRedirect();
        self::assertSelectorExists('[data-controller="constructeur"]');
        self::assertSelectorExists('select[name="refait"] option[selected][data-url="/contact"]', 'l\'aperçu d\'une page vide montre la page actuelle');

        $blocs = [
            ['code' => 'bloc-a-heros', 'reglages' => ['titre' => 'Noël sans trop de sucre', 'boutons' => 'Réserver | /creneaux', 'photo' => 'images/cz/ph-famille.jpg']],
            ['code' => 'bloc-inconnu', 'reglages' => []],
            ['code' => 'bloc-a-faq', 'reglages' => ['questions' => "Dès quel âge ? | 4 ans, en duo.", 'pirate' => 'ignoré']],
        ];
        $formulaire = $crawler->selectButton('Enregistrer')->form();
        $formulaire['blocs'] = json_encode($blocs);
        $formulaire['publiee']->tick();
        $this->client->submit($formulaire);
        self::assertResponseRedirects();

        $page = self::getContainer()->get('doctrine')->getRepository(Page::class)->findOneBy(['slug' => 'atelier-noel']);
        self::assertTrue($page->isPubliee());
        self::assertSame('app_contact', $page->getRefait());
        self::assertSame(['bloc-a-heros', 'bloc-a-faq'], array_column($page->getBlocs(), 'code'), 'un bloc inconnu est écarté');
        self::assertArrayNotHasKey('pirate', $page->getBlocs()[1]['reglages'], 'un réglage inconnu est écarté');

        $this->client->getCookieJar()->clear();
        $this->client->request('GET', '/pages/atelier-noel');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Noël sans trop de sucre');
        self::assertSelectorTextContains('main', 'Dès quel âge ?');
        self::assertSelectorExists('main a[href="/creneaux"]');
    }

    public function testPageEnBrouillonInvisibleDuPublic(): void
    {
        $em = self::getContainer()->get('doctrine')->getManager();
        $em->persist((new Page())->setTitre('Brouillon')->setSlug('brouillon'));
        $em->flush();

        $this->client->request('GET', '/pages/brouillon');
        self::assertResponseStatusCodeSame(404);
    }
}

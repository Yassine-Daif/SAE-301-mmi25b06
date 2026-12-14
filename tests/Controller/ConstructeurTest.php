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

    public function testModifierUnePageDuSiteAvecDesBlocsAutourDeSonContenu(): void
    {
        $this->client->loginUser(self::utilisateur('gerant@chouzy.fr'));
        $crawler = $this->client->request('GET', '/admin/constructeur');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.cst-cartes', 'Contact');

        $this->client->submit($crawler->filter('form[action="/admin/constructeur/site/app_contact"]')->form());
        $crawler = $this->client->followRedirect();
        self::assertSelectorExists('[data-controller="constructeur"]');
        self::assertStringStartsWith('/contact?constructeur=', $crawler->filter('iframe.cze-cadre')->attr('src'));

        $blocs = [
            ['id' => 'heros', 'code' => 'bloc-a-heros', 'reglages' => ['titre' => 'Noël sans trop de sucre', 'boutons' => 'Réserver | /creneaux', 'photo' => 'images/cz/ph-famille.jpg']],
            ['id' => 'contenu', 'code' => 'contenu', 'reglages' => []],
            ['code' => 'bloc-inconnu', 'reglages' => []],
            ['code' => 'groupe', 'reglages' => ['fond' => 'pate'], 'enfants' => [
                ['code' => 'titre', 'reglages' => ['texte' => 'Bon à savoir', 'niveau' => 'h2']],
                ['code' => 'bloc-a-faq', 'reglages' => ['questions' => 'Dès quel âge ? | 4 ans, en duo.', 'pirate' => 'ignoré']],
                ['code' => 'bouton', 'reglages' => ['texte' => 'Piège', 'lien' => 'javascript:alert(1)']],
            ]],
        ];
        $formulaire = $crawler->filter('form.cze-app')->form();
        $formulaire['blocs'] = json_encode($blocs);
        $formulaire['publiee']->tick();
        $this->client->request('POST', $formulaire->getUri(), $formulaire->getPhpValues(), [], ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        self::assertTrue(json_decode($this->client->getResponse()->getContent(), true)['ok']);

        $page = self::getContainer()->get('doctrine')->getRepository(Page::class)->findOneBy(['refait' => 'app_contact']);
        self::assertTrue($page->isPubliee());
        self::assertSame(['bloc-a-heros', 'contenu', 'groupe'], array_column($page->getBlocs(), 'code'), 'un bloc inconnu est écarté');
        self::assertSame(['titre', 'bloc-a-faq', 'bouton'], array_column($page->getBlocs()[2]['enfants'], 'code'), 'les blocs imbriqués sont gardés');
        self::assertArrayNotHasKey('pirate', $page->getBlocs()[2]['enfants'][1]['reglages'], 'un réglage inconnu est écarté');

        $this->client->request('POST', '/admin/constructeur/'.$page->getId().'/fragment', ['blocs' => json_encode($blocs), '_token' => $formulaire['_token']->getValue()]);
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-czc-id="heros"]');
        self::assertSelectorExists('[data-czc-contenu]', 'le contenu du site garde sa place, l\'éditeur y remet l\'original');

        $this->client->getCookieJar()->clear();
        $this->client->request('GET', '/contact?constructeur='.$page->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.czc-noeud', 'le mode édition est réservé à l\'équipe');
        self::assertSelectorTextContains('h1', 'Noël sans trop de sucre');
        self::assertSelectorTextContains('main .cz-groupe--pate', 'Dès quel âge ?');
        self::assertSelectorTextContains('main .czc-contenu', 'Téléphone', 'le contenu d\'origine de la page reste à sa place');
        self::assertSelectorNotExists('main a[href^="javascript"]');
    }

    public function testCreerUneNouvellePage(): void
    {
        $this->client->loginUser(self::utilisateur('gerant@chouzy.fr'));
        $crawler = $this->client->request('GET', '/admin/constructeur');
        $this->client->submit($crawler->selectButton('Créer la page')->form(['titre' => 'Atelier de Noël', 'slug' => 'atelier-noel', 'univers' => 'adultes']));
        $crawler = $this->client->followRedirect();
        $formulaire = $crawler->filter('form.cze-app')->form();
        $formulaire['blocs'] = json_encode([['code' => 'colonnes', 'reglages' => ['nombre' => '2'], 'enfants' => [['code' => 'paragraphe', 'reglages' => ['texte' => 'Une colonne']]]]]);
        $formulaire['publiee']->tick();
        $this->client->submit($formulaire);
        self::assertResponseRedirects();

        $this->client->getCookieJar()->clear();
        $this->client->request('GET', '/pages/atelier-noel');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main .cz-colonnes--2', 'Une colonne');
    }

    /** Chaque page fixe arrive découpée en blocs, et publiée telle quelle elle garde ses textes. */
    public function testLesPagesFixesArriventDecoupeesEnBlocs(): void
    {
        $pages = [
            'app_accueil' => ['/', 'Trois étapes, zéro stress'],
            'app_entre_grands' => ['/entre-grands', 'Moins de sucre, autant de plaisir.'],
            'app_qui_sommes_nous' => ['/qui-sommes-nous', 'Bio et local'],
            'app_contact' => ['/contact', '03 25 00 00 00'],
            'app_faq' => ['/questions-frequentes', 'On repart avec quoi ?'],
            'app_accessibilite' => ['/accessibilite', 'Signaler un problème'],
            'app_mentions_legales' => ['/mentions-legales', 'Projet universitaire'],
            'app_confidentialite' => ['/confidentialite', 'Durée de conservation'],
        ];
        $em = self::getContainer()->get('doctrine')->getManager();
        $em->createQuery('DELETE FROM '.Page::class)->execute();
        $this->client->loginUser(self::utilisateur('gerant@chouzy.fr'));
        $crawler = $this->client->request('GET', '/admin/constructeur');
        $depot = $em->getRepository(Page::class);
        foreach ($pages as $route => [$adresse, $texte]) {
            $this->client->submit($crawler->filter('form[action="/admin/constructeur/site/'.$route.'"]')->form());
            $page = $depot->findOneBy(['refait' => $route]);
            self::assertNotContains('contenu', array_column($page->getBlocs(), 'code'), $route.' est découpée');
            $page->setPubliee(true);
            $em->flush();
        }

        $this->client->getCookieJar()->clear();
        foreach ($pages as $route => [$adresse, $texte]) {
            $this->client->request('GET', $adresse);
            self::assertResponseIsSuccessful($route);
            self::assertSelectorExists('main .cz-el, main .bloc', $route.' est faite de blocs');
            self::assertAnySelectorTextContains('main', $texte, $route);
        }
        self::assertSelectorNotExists('main a[href^="javascript"]');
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

<?php

namespace App\Tests\Controller;

use App\Tests\BaseDeDemo;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Le back-office ne s'ouvre qu'en tapant /admin : aucun lien ni aucune redirection du site n'y mène, même pour le gérant. */
final class BackOfficeCacheTest extends WebTestCase
{
    use BaseDeDemo;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::chargerBase(self::$kernel);
        $this->client->loginUser(self::utilisateur('gerant@chouzy.fr'));
    }

    public function testLEspaceNeRenvoiePasLeGerantAuBackOffice(): void
    {
        $this->client->request('GET', '/espace');

        self::assertResponseRedirects();
        self::assertStringStartsNotWith('/admin', $this->client->getResponse()->headers->get('Location'));
    }

    public function testLaConnexionDejaFaiteNeRenvoiePasAuBackOffice(): void
    {
        $this->client->followRedirects();
        $this->client->request('GET', '/connexion');

        self::assertStringStartsNotWith('/admin', $this->client->getRequest()->getPathInfo());
    }

    public function testAucunePageDuSiteNAUnLienVersLeBackOffice(): void
    {
        foreach (['/', '/ateliers', '/compte', '/profils', '/enfants', '/entre-grands', '/boutique'] as $url) {
            $this->client->request('GET', $url);
            if ($this->client->getResponse()->isRedirection()) {
                $this->client->followRedirect();
            }
            $liens = $this->client->getCrawler()->filter('a[href^="/admin"], form[action^="/admin"]');
            self::assertCount(0, $liens, "$url mène au back-office");
        }
    }
}

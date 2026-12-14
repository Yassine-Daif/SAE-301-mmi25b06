<?php

namespace App\Tests\Controller;

use App\Entity\Utilisateur;
use App\Tests\BaseDeDemo;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Mes informations : coordonnées, code parent et mot de passe, toujours confirmés par le mot de passe actuel. */
final class InformationsTest extends WebTestCase
{
    use BaseDeDemo;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::chargerBase(self::$kernel);
        $this->client->loginUser(self::utilisateur('sophie@exemple.fr'));
    }

    public function testEnregistrerNoteLaDateEtAfficheLeMessageDansLaPage(): void
    {
        $crawler = $this->client->request('GET', '/compte/informations');
        self::assertSelectorTextContains('.infos__date', 'jamais');
        $this->client->submit($crawler->selectButton('Enregistrer les modifications')->form([
            'informations[telephone]' => '06 11 22 33 44',
            'informations[motDePasseActuel]' => 'chouzy2026',
        ]));
        self::assertResponseRedirects('/compte/informations');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.compte__page .b-message', 'Vos informations ont bien été enregistrées.');
        self::assertSelectorTextNotContains('.infos__date', 'jamais');
        self::assertNotNull(self::em()->getRepository(Utilisateur::class)->findOneBy(['email' => 'sophie@exemple.fr'])->getInformationsModifieesLe());
    }

    public function testNouveauMotDePasseSansMajusculeNiChiffreRefuse(): void
    {
        $crawler = $this->client->request('GET', '/compte/informations');
        $this->client->submit($crawler->selectButton('Enregistrer les modifications')->form([
            'informations[nouveauMotDePasse][first]' => 'gateauxmaison',
            'informations[nouveauMotDePasse][second]' => 'gateauxmaison',
            'informations[motDePasseActuel]' => 'chouzy2026',
        ]));
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.infos__securite', 'Le mot de passe doit contenir une majuscule.');
        self::assertSelectorTextContains('.infos__securite', 'Le mot de passe doit contenir un chiffre.');
    }
}

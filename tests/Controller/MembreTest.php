<?php

namespace App\Tests\Controller;

use App\Entity\Profil;
use App\Tests\BaseDeDemo;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Ajouter un membre de la famille depuis l'espace parent. */
final class MembreTest extends WebTestCase
{
    use BaseDeDemo;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::chargerBase(self::$kernel);
        $this->client->loginUser(self::utilisateur('sophie@exemple.fr'));
    }

    public function testAjouterUnEnfantAvecSonAvatar(): void
    {
        $crawler = $this->client->request('GET', '/compte/profils/ajouter');
        self::assertCount(16, $crawler->filter('.membre__avatar input'));
        self::assertSame('🦊', $crawler->filter('.membre__avatar input[checked]')->attr('value'));
        $this->client->submit($crawler->selectButton('Ajouter ce membre')->form([
            'profil[prenom]' => 'Nina',
            'profil[type]' => Profil::TYPE_ENFANT,
            'profil[dateNaissance]' => (new \DateTimeImmutable('-6 years'))->format('Y-m-d'),
            'profil[avatar]' => '🐯',
        ]));
        self::assertResponseRedirects('/compte');
        $nina = self::em()->getRepository(Profil::class)->findOneBy(['prenom' => 'Nina']);
        self::assertSame('🐯', $nina->getAvatar());
        self::assertSame('sophie@exemple.fr', $nina->getUtilisateur()->getEmail());
    }

    public function testEnfantSansDateEtSansPrenomRefuse(): void
    {
        $crawler = $this->client->request('GET', '/compte/profils/ajouter');
        $this->client->submit($crawler->selectButton('Ajouter ce membre')->form([
            'profil[prenom]' => '',
            'profil[type]' => Profil::TYPE_ENFANT,
        ]));
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.membre', 'Indiquez la date de naissance de l\'enfant.');
    }

    public function testModifierGardeLAvatarDUnAdulte(): void
    {
        $sophie = self::em()->getRepository(Profil::class)->findOneBy(['prenom' => 'Sophie']);
        $crawler = $this->client->request('GET', '/compte/profils/'.$sophie->getId().'/modifier');
        self::assertSame('👩', $crawler->filter('.membre__avatar input[checked]')->attr('value'));
        self::assertSelectorTextContains('.membre__actions', 'Enregistrer');
    }
}

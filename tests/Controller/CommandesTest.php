<?php

namespace App\Tests\Controller;

use App\Entity\Utilisateur;
use App\Tests\BaseDeDemo;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Mes commandes : compteurs, filtres, actions selon le statut, détail, justificatif et « Commander à nouveau ». */
final class CommandesTest extends WebTestCase
{
    use BaseDeDemo;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::chargerBase(self::$kernel);
    }

    public function testListeAvecUneVarianteParStatut(): void
    {
        $this->client->loginUser(self::utilisateur('sophie@exemple.fr'));
        $crawler = $this->client->request('GET', '/compte/commandes');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.cmds__compteurs', '4 Toutes les commandes');
        self::assertSelectorTextContains('.cmds__compteur--finie', '1 Terminée');
        self::assertCount(4, $crawler->filter('.cmds__tableau tbody tr'));
        // AdminTest peut annuler la commande CMD-2026-0001 : on ne vérifie que les commandes 0005 à 0007.
        self::assertSelectorExists('.cmd-statut--prete');
        self::assertSelectorExists('a[href$="/compte/commandes/CMD-2026-0005#retrait"]');
        // Le justificatif n'est proposé dans la liste que pour une commande retirée.
        self::assertCount(1, $crawler->filter('a[href$="/justificatif"]'));
        self::assertGreaterThanOrEqual(2, $crawler->filter('.cmds__menu button:contains("Commander à nouveau")')->count());
    }

    public function testFiltres(): void
    {
        $this->client->loginUser(self::utilisateur('sophie@exemple.fr'));
        $crawler = $this->client->request('GET', '/compte/commandes?etat=terminee');
        self::assertCount(1, $crawler->filter('.cmds__tableau tbody tr'));
        $crawler = $this->client->request('GET', '/compte/commandes?q=tote');
        self::assertSame('CMD-2026-0005', trim($crawler->filter('.cmds__tableau tbody th')->text()));
        $crawler = $this->client->request('GET', '/compte/commandes?periode=30j');
        self::assertCount(3, $crawler->filter('.cmds__tableau tbody tr'));
        $this->client->request('GET', '/compte/commandes?q=introuvable');
        self::assertSelectorTextContains('.cmds__aucune', 'Aucune commande ne correspond');
    }

    public function testEtatVide(): void
    {
        $compte = (new Utilisateur())->setEmail('nouveau@exemple.fr')->setPrenom('Noé')->setNom('Petit')->setPassword('x')->setDateInscription(new \DateTimeImmutable());
        self::em()->persist($compte);
        self::em()->flush();
        $this->client->loginUser($compte);
        $this->client->request('GET', '/compte/commandes');
        self::assertSelectorTextContains('.cmds__vide h2', 'Aucune commande pour le moment');
        self::assertSelectorExists('.cmds__vide a[href="/boutique"]');
    }

    public function testDetailJustificatifEtCommanderANouveau(): void
    {
        $this->client->loginUser(self::utilisateur('sophie@exemple.fr'));
        $crawler = $this->client->request('GET', '/compte/commandes/CMD-2026-0006');
        self::assertSelectorTextContains('h1', 'Détail de la commande CMD-2026-0006');
        self::assertSelectorTextContains('.cmd__articles', 'Tasse');
        $this->client->request('GET', '/compte/commandes/CMD-2026-0006/justificatif');
        self::assertSelectorTextContains('h1', 'Justificatif de commande');

        $this->client->submit($crawler->selectButton('Commander à nouveau')->form());
        self::assertResponseRedirects('/panier');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Les articles de la commande CMD-2026-0006 sont dans votre panier.');
    }

    public function testCommandeDUnAutreCompteIntrouvable(): void
    {
        $this->client->loginUser(self::utilisateur('sophie@exemple.fr'));
        $this->client->request('GET', '/compte/commandes/CMD-2026-0002/justificatif');
        self::assertResponseStatusCodeSame(404);
    }
}

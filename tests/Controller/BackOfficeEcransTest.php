<?php

namespace App\Tests\Controller;

use App\Entity\Commande;
use App\Entity\MessageContact;
use App\Entity\Produit;
use App\Tests\BaseDeDemo;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Écrans métier du back-office : boîte de réception, suivi des commandes, réservations par créneau, stocks. */
final class BackOfficeEcransTest extends WebTestCase
{
    use BaseDeDemo;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::chargerBase(self::$kernel);
        $this->client->loginUser(self::utilisateur('gerant@chouzy.fr'));
    }

    public function testLesEcransSAffichent(): void
    {
        foreach ([
            '/admin/message-contact/boite' => '.cz-boite',
            '/admin/commande/suivi' => '.cz-colonnes',
            '/admin/reservation/par-creneau' => '.cz-resa',
            '/admin/produit/stocks' => '.cz-produit',
        ] as $url => $selecteur) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
            self::assertSelectorExists($selecteur);
        }
    }

    public function testRepondreDepuisLaBoite(): void
    {
        $message = self::em()->getRepository(MessageContact::class)->findOneBy(['reponse' => null]);
        $crawler = $this->client->request('GET', '/admin/message-contact/boite?id='.$message->getId());
        $form = $crawler->selectButton('Envoyer la réponse')->form();
        $this->client->submit($form, ['reponse' => 'Bonjour, oui, avec plaisir.']);

        self::assertEmailCount(1);
        self::assertResponseRedirects('/admin/message-contact/boite?id='.$message->getId().'&filtre=repondus');
        self::em()->clear();
        self::assertSame('Bonjour, oui, avec plaisir.', self::em()->find(MessageContact::class, $message->getId())->getReponse());
    }

    public function testLaBoiteMontreDAbordLesMessagesSansReponse(): void
    {
        $this->client->request('GET', '/admin/message-contact/boite');
        $sansReponse = self::em()->getRepository(MessageContact::class)->count(['reponse' => null]);

        self::assertSelectorCount($sansReponse, '.cz-boite__item');
    }

    public function testUneCommandePasseALaColonneSuivante(): void
    {
        $crawler = $this->client->request('GET', '/admin/commande/suivi');
        $carte = $crawler->filter('.cz-colonne--a_preparer .cz-commande')->first();
        $numero = $carte->filter('header strong')->text();
        $this->client->submit($carte->filter('form')->form());

        self::assertResponseRedirects('/admin/commande/suivi');
        self::assertEmailCount(1);
        self::em()->clear();
        self::assertSame(Commande::STATUT_PRETE, self::em()->getRepository(Commande::class)->findOneBy(['numero' => $numero])->getStatut());
    }

    public function testChangerLeStockEtLaMiseEnVente(): void
    {
        $produit = self::em()->getRepository(Produit::class)->findOneBy([], ['id' => 'ASC']);
        $stock = $produit->getStock();
        $crawler = $this->client->request('GET', '/admin/produit/stocks');
        $carte = $crawler->filter('#produit-'.$produit->getId());

        $this->client->submit($carte->selectButton('+5')->form());
        self::assertResponseRedirects();
        $crawler = $this->client->request('GET', '/admin/produit/stocks');
        $this->client->submit($crawler->filter('#produit-'.$produit->getId())->selectButton('En vente')->form());

        self::em()->clear();
        $produit = self::em()->find(Produit::class, $produit->getId());
        self::assertSame($stock + 5, $produit->getStock());
        self::assertFalse($produit->isActif());
    }

    public function testLeStockNeDescendPasSousZero(): void
    {
        $produit = self::em()->getRepository(Produit::class)->findOneBy([], ['id' => 'ASC']);
        $produit->setStock(0);
        self::em()->flush();
        $crawler = $this->client->request('GET', '/admin/produit/stocks');
        $jeton = $crawler->filter('#produit-'.$produit->getId().' input[name=_token]')->attr('value');

        $this->client->request('POST', '/admin/produit/'.$produit->getId().'/stock', ['_token' => $jeton, 'ajout' => -1]);

        self::em()->clear();
        self::assertSame(0, self::em()->find(Produit::class, $produit->getId())->getStock());
    }
}

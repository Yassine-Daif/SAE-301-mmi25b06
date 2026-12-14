<?php

namespace App\Tests\Controller;

use App\Entity\CarteCadeau;
use App\Entity\Commande;
use App\Entity\Reservation;
use App\Tests\BaseDeDemo;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** « Payer sur place » : proposé partout où l'on paie, sans carte bancaire. */
final class PaiementSurPlaceTest extends WebTestCase
{
    use BaseDeDemo;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::chargerBase(self::$kernel);
        $this->client->loginUser(self::utilisateur('lucas@exemple.fr'));
    }

    public function testCommandeBoutiqueReglerAuRetrait(): void
    {
        $this->client->request('GET', '/boutique/carnet-recettes');
        $this->client->submitForm('Ajouter au panier', ['quantite' => 1]);
        $crawler = $this->client->request('GET', '/commande');
        $this->client->submit($crawler->filter('form[name="paiement"]')->form([
            'paiement[mode]' => Reservation::PAIEMENT_SUR_PLACE,
            'paiement[conditions]' => true,
        ]));
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'votre commande est enregistrée');
        self::assertSelectorTextContains('.recap__total', 'À régler au retrait');

        $commande = self::em()->getRepository(Commande::class)->findOneBy(['modePaiement' => Reservation::PAIEMENT_SUR_PLACE], ['id' => 'DESC']);
        self::assertSame('À régler au retrait', $commande->getStatutLibelle());
    }

    public function testCarteCadeauARegler(): void
    {
        $crawler = $this->client->request('GET', '/offrir');
        $this->client->submit($crawler->filter('#offrir')->form([
            'offrir[destinataire]' => 'Inès',
            'offrir[envoi]' => 'email',
            'offrir[emailDestinataire]' => 'ines@exemple.fr',
        ]));
        $crawler = $this->client->followRedirect();
        $this->client->submit($crawler->filter('form[name="paiement"]')->form([
            'paiement[mode]' => Reservation::PAIEMENT_SUR_PLACE,
            'paiement[conditions]' => true,
        ]));
        // Seul l'acheteur est prévenu : la personne reçoit sa carte une fois le paiement enregistré.
        self::assertEmailCount(1);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.b-message', 'Carte à régler à l\'atelier');

        $carte = self::em()->getRepository(CarteCadeau::class)->findOneBy(['destinataire' => 'Inès']);
        self::assertTrue($carte->isARegler());
        self::assertFalse($carte->isUtilisable());

        // Le gérant enregistre le paiement : la carte devient utilisable et part chez Inès.
        $this->client->loginUser(self::utilisateur('gerant@chouzy.fr'));
        $crawler = $this->client->request('GET', '/admin/carte-cadeau/'.$carte->getId().'/edit');
        $form = $crawler->filter('form[name="CarteCadeau"]')->form();
        $form['CarteCadeau[aRegler]']->untick();
        $this->client->submit($form);
        // Le journal des e-mails garde aussi celui de l'acheteur : le second part chez Inès.
        self::assertEmailCount(2);
        self::assertEmailAddressContains(self::getMailerMessage(1), 'To', 'ines@exemple.fr');
        self::em()->clear();
        self::assertTrue(self::em()->find(CarteCadeau::class, $carte->getId())->isUtilisable());
    }
}

<?php

namespace App\Tests\Controller;

use App\Tests\BaseDeDemo;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Page Offrir : on choisit une formule, on personnalise la carte, on choisit l'envoi, puis on passe au paiement. */
final class OffrirTest extends WebTestCase
{
    use BaseDeDemo;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::chargerBase(self::$kernel);
        $this->client->loginUser(self::utilisateur('sophie@exemple.fr'));
    }

    public function testLesFormulesEtLeRecapitulatif(): void
    {
        $this->client->request('GET', '/offrir');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(12, '.offrir__tuiles:not(.offrir__tuiles--envoi) .offrir__tuile', '11 formules et le montant libre');
        self::assertSelectorTextContains('.offrir__tuile', '48 €');
        self::assertSelectorTextContains('.offrir-carte__montant', '48 €', 'la première formule est choisie d\'avance');
        self::assertSelectorTextContains('.offrir__selection', 'Enfant 6 à 11 ans');
        self::assertSelectorExists('button[form="offrir"]', 'le bouton du récapitulatif envoie le formulaire');
    }

    public function testCarteAImprimerAvecMontantLibre(): void
    {
        $crawler = $this->client->request('GET', '/offrir');
        $this->client->submit($crawler->filter('#offrir')->form([
            'offrir[tarif]' => '',
            'offrir[montantLibre]' => 50,
            'offrir[destinataire]' => 'Léa',
            'offrir[message]' => 'Joyeux anniversaire !',
            'offrir[envoi]' => 'imprimer',
        ]));
        self::assertResponseRedirects('/offrir/paiement');
        $cadeau = $this->client->getRequest()->getSession()->get('offrir');
        self::assertSame(5000, $cadeau['montant']);
        self::assertSame('Léa', $cadeau['destinataire']);
    }

    public function testMontantLibreBorne(): void
    {
        $crawler = $this->client->request('GET', '/offrir');
        self::assertSame('500', $crawler->filter('[name="offrir[montantLibre]"]')->attr('max'));
        $this->client->submit($crawler->filter('#offrir')->form([
            'offrir[tarif]' => '',
            'offrir[montantLibre]' => 99999999,
            'offrir[destinataire]' => 'Léa',
            'offrir[envoi]' => 'imprimer',
        ]));
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.offrir__libre', 'Choisissez un montant entre 49 et 500 €.');
    }

    public function testMessageTropLongEtPrenomManquant(): void
    {
        $crawler = $this->client->request('GET', '/offrir');
        $this->client->submit($crawler->filter('#offrir')->form([
            'offrir[destinataire]' => '',
            'offrir[message]' => str_repeat('a', 161),
            'offrir[envoi]' => 'imprimer',
        ]));
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('#etape-2', 'Pour qui est ce cadeau ?');
        self::assertSelectorTextContains('.offrir-carte__montant', '48 €', 'la formule choisie reste affichée');
    }
}

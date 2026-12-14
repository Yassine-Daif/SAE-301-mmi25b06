<?php

namespace App\Tests\Controller;

use App\Entity\MessageContact;
use App\Tests\BaseDeDemo;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Formulaire de contact : le message arrive dans le back-office, le gérant y répond par e-mail. */
final class ContactTest extends WebTestCase
{
    use BaseDeDemo;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::chargerBase(self::$kernel);
    }

    private function envoyer(array $champs): void
    {
        $crawler = $this->client->request('GET', '/contact');
        $form = $crawler->selectButton('Envoyer ma demande')->form();
        $this->client->submit($form, $champs);
    }

    public function testUnMessageArriveDansLeBackOfficeEtOnYRepond(): void
    {
        $this->envoyer([
            'contact[nom]' => 'Inès Robert',
            'contact[email]' => 'ines@exemple.fr',
            'contact[sujet]' => 'groupe',
            'contact[message]' => 'Bonjour, organisez-vous des ateliers pour une classe de CE2 ?',
            'contact[consentement]' => true,
        ]);
        self::assertResponseRedirects('/contact');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'votre message est bien envoyé');

        $message = self::em()->getRepository(MessageContact::class)->findOneBy(['email' => 'ines@exemple.fr']);
        self::assertNotNull($message);
        self::assertFalse($message->isLu());

        $this->client->loginUser(self::utilisateur('gerant@chouzy.fr'));
        $this->client->request('GET', '/admin/message-contact');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Inès Robert');

        $crawler = $this->client->request('GET', '/admin/message-contact/'.$message->getId().'/repondre');
        $form = $crawler->selectButton('Envoyer la réponse')->form();
        $this->client->submit($form, ['reponse' => 'Bonjour, oui : le mardi matin, pour 12 élèves au plus.']);
        self::assertEmailCount(1);
        self::assertEmailAddressContains(self::getMailerMessage(), 'To', 'ines@exemple.fr');
        self::assertResponseRedirects();

        self::em()->clear();
        $message = self::em()->getRepository(MessageContact::class)->find($message->getId());
        self::assertTrue($message->isLu());
        self::assertSame('Bonjour, oui : le mardi matin, pour 12 élèves au plus.', $message->getReponse());
    }

    public function testMessageIncompletRefuse(): void
    {
        $avant = self::em()->getRepository(MessageContact::class)->count([]);
        $this->envoyer(['contact[nom]' => '', 'contact[email]' => 'pas-un-email', 'contact[message]' => 'court']);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Indiquez votre nom.');
        self::assertSelectorTextContains('body', 'Choisissez le sujet de votre demande.');
        self::assertSelectorTextContains('body', 'Cochez la case pour que nous puissions vous répondre.');
        self::assertSame($avant, self::em()->getRepository(MessageContact::class)->count([]));
    }

    public function testRobotQuiRemplitLePiegeRefuse(): void
    {
        $avant = self::em()->getRepository(MessageContact::class)->count([]);
        $this->envoyer([
            'contact[nom]' => 'Robot',
            'contact[email]' => 'robot@exemple.fr',
            'contact[message]' => 'Achetez mes produits, offre incroyable.',
            'contact[sujet]' => 'autre',
            'contact[consentement]' => true,
            'contact[site]' => 'https://spam.example',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame($avant, self::em()->getRepository(MessageContact::class)->count([]));
    }
}

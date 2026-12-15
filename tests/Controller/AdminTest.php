<?php

namespace App\Tests\Controller;

use App\Entity\Commande;
use App\Entity\Creneau;
use App\Entity\Produit;
use App\Entity\Reservation;
use App\Tests\BaseDeDemo;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Back-office du gérant : chaque page s'ouvre, et les actions métier font ce qu'elles disent. */
final class AdminTest extends WebTestCase
{
    use BaseDeDemo;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::chargerBase(self::$kernel);
        $this->client->loginUser(self::utilisateur('gerant@chouzy.fr'));
    }

    public static function entites(): iterable
    {
        foreach (['activite', 'creneau', 'tarif', 'reduction', 'reservation', 'produit', 'categorie', 'commande', 'carte-cadeau', 'recette', 'badge', 'defi', 'utilisateur', 'partenaire', 'message-contact'] as $e) {
            yield $e => [$e];
        }
    }

    #[DataProvider('entites')]
    public function testPagesDuCrud(string $entite): void
    {
        $crawler = $this->client->request('GET', "/admin/$entite");
        self::assertResponseIsSuccessful("liste $entite");

        $lien = $crawler->filter('a.action-detail, a.action-edit')->first();
        if ($lien->count()) {
            $this->client->click($lien->link());
            self::assertResponseIsSuccessful("détail ou édition $entite");
        }
        if (!\in_array($entite, ['reservation', 'commande', 'carte-cadeau', 'utilisateur', 'message-contact'], true)) {
            $this->client->request('GET', "/admin/$entite/new");
            self::assertResponseIsSuccessful("création $entite");
        }
    }

    public function testTitresEtBoutonsEnFrancais(): void
    {
        $this->client->request('GET', '/admin/activite');
        self::assertSelectorTextSame('.action-new', 'Ajouter');

        $this->client->request('GET', '/admin/activite/new');
        self::assertPageTitleSame('Ajouter : Atelier');
    }

    public function testTableauDeBord(): void
    {
        $this->client->request('GET', '/admin');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.cz-carte--alerte', 'à préparer');
        self::assertSelectorTextContains('body', 'Tablier'); // stock bas des fixtures
    }

    public function testClientRefuse(): void
    {
        $this->client->loginUser(self::utilisateur('sophie@exemple.fr'));
        $this->client->request('GET', '/admin');
        self::assertResponseStatusCodeSame(403);
    }

    public function testAppelDuJour(): void
    {
        $creneau = self::creneauPresqueComplet();
        $crawler = $this->client->request('GET', '/admin/creneau/'.$creneau->getId().'/appel');
        self::assertResponseIsSuccessful();
        $form = $crawler->selectButton('Enregistrer l\'appel')->form();
        $form['presents'][0]->tick();
        $this->client->submit($form);
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', '1 présent(s)');
    }

    public function testSerieDeCreneaux(): void
    {
        $avant = self::em()->getRepository(Creneau::class)->count([]);
        $crawler = $this->client->request('GET', '/admin/creneau/serie');
        $form = $crawler->selectButton('Créer les créneaux')->form();
        $lundi = new \DateTimeImmutable('monday next week');
        $form['serie_creneaux[jours]'][1]->tick(); // mercredi (la liste commence au mardi), soir libre
        $this->client->submit($form, [
            'serie_creneaux[heure]' => '18:00',
            'serie_creneaux[du]' => $lundi->format('Y-m-d'),
            'serie_creneaux[au]' => $lundi->modify('+20 days')->format('Y-m-d'),
            'serie_creneaux[capacite]' => 8,
        ]);
        self::assertResponseRedirects('/admin/creneau');
        self::assertSame($avant + 3, self::em()->getRepository(Creneau::class)->count([]));
    }

    public function testSerieSauteLesJoursOuLAtelierEstDejaPris(): void
    {
        $avant = self::em()->getRepository(Creneau::class)->count([]);
        $crawler = $this->client->request('GET', '/admin/creneau/serie');
        self::assertSelectorTextNotContains('form', 'Dimanche');
        self::assertSelectorTextNotContains('form', 'Lundi');
        $form = $crawler->selectButton('Créer les créneaux')->form();
        $lundi = new \DateTimeImmutable('monday next week');
        $form['serie_creneaux[jours]'][1]->tick(); // mercredi : les cookies de 14 h y sont déjà
        $this->client->submit($form, [
            'serie_creneaux[heure]' => '14:00',
            'serie_creneaux[du]' => $lundi->format('Y-m-d'),
            'serie_creneaux[au]' => $lundi->modify('+20 days')->format('Y-m-d'),
            'serie_creneaux[capacite]' => 8,
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Jour sauté');
        self::assertLessThan($avant + 3, self::em()->getRepository(Creneau::class)->count([]));
    }

    public function testAnnulerReservationProposeLaPlace(): void
    {
        $creneau = self::creneauComplet();
        $confirmee = $creneau->getReservationsOccupantes()[0];
        $premier = $creneau->getListeAttente()[0];

        $crawler = $this->client->request('GET', '/admin/reservation/'.$confirmee->getId());
        $this->client->submit($crawler->filter('form[action*="/annuler"]')->form());
        self::assertResponseRedirects();

        self::em()->clear();
        self::assertSame(Reservation::STATUT_ANNULEE, self::em()->find(Reservation::class, $confirmee->getId())->getStatut());
        self::assertSame(Reservation::STATUT_PLACE_PROPOSEE, self::em()->find(Reservation::class, $premier->getId())->getStatut());
    }

    public function testCommandePretePuisAnnuleeRemetEnStock(): void
    {
        $commande = self::em()->getRepository(Commande::class)->findOneBy(['statut' => Commande::STATUT_A_PREPARER]);
        $ligne = $commande->getLignes()->first();
        $stock = $ligne->getProduit()->getStock();

        $crawler = $this->client->request('GET', '/admin/commande/'.$commande->getId());
        $this->client->submit($crawler->filter('form[action*="/statut/prete"]')->form());
        self::assertEmailCount(1);
        $crawler = $this->client->followRedirect();
        $this->client->submit($crawler->filter('form[action*="/statut/annulee"]')->form());

        self::em()->clear();
        self::assertSame(Commande::STATUT_ANNULEE, self::em()->find(Commande::class, $commande->getId())->getStatut());
        self::assertSame($stock + $ligne->getQuantite(), self::em()->find(Produit::class, $ligne->getProduit()->getId())->getStock());
    }

    public function testEditionCreneauRefuseUneCapaciteTropPetite(): void
    {
        $creneau = self::creneauPresqueComplet(); // 6 places prises sur 8
        $crawler = $this->client->request('GET', '/admin/creneau/'.$creneau->getId().'/edit');
        self::assertResponseIsSuccessful();
        $form = $crawler->filter('form[name="Creneau"]')->form();

        $this->client->submit($form, ['Creneau[capacite]' => 4]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'La capacité ne peut pas être plus petite');

        $this->client->submit($form, ['Creneau[capacite]' => 10]);
        self::assertResponseRedirects();
        self::em()->clear();
        self::assertSame(10, self::em()->find(Creneau::class, $creneau->getId())->getCapacite());
    }

    public function testEditionRecetteAvecSesEtapes(): void
    {
        $recette = self::em()->getRepository(\App\Entity\Recette::class)->findOneBy([]);
        $crawler = $this->client->request('GET', '/admin/recette/'.$recette->getId().'/edit');
        self::assertResponseIsSuccessful();
        $form = $crawler->filter('form[name="Recette"]')->form();
        $this->client->submit($form, ['Recette[etapes][0][texte]' => 'Lave-toi les mains.']);
        self::assertResponseRedirects();
        self::em()->clear();
        self::assertSame('Lave-toi les mains.', self::em()->find(\App\Entity\Recette::class, $recette->getId())->getEtapes()->first()->getTexte());
    }
}

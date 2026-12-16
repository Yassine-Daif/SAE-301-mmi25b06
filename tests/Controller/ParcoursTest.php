<?php

namespace App\Tests\Controller;

use App\Entity\Activite;
use App\Entity\Produit;
use App\Entity\Recette;
use App\Entity\Tarif;
use App\Tests\BaseDeDemo;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** Parcours de bout en bout, comme un vrai visiteur (requêtes HTTP simulées). */
final class ParcoursTest extends WebTestCase
{
    use BaseDeDemo;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::chargerBase(self::$kernel);
    }

    public static function pagesPubliques(): iterable
    {
        foreach (['/', '/ateliers', '/creneaux', '/offres', '/recettes', '/partenaires', '/boutique', '/panier', '/connexion', '/inscription', '/confort', '/offrir', '/enfants', '/enfants/jeux', '/entre-grands', '/qui-sommes-nous', '/contact', '/accessibilite', '/mentions-legales', '/confidentialite'] as $url) {
            yield $url => [$url];
        }
    }

    #[DataProvider('pagesPubliques')]
    public function testPagePublique(string $url): void
    {
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
    }

    public function testPagesDetail(): void
    {
        foreach ([
            '/ateliers/'.self::em()->getRepository(Activite::class)->findOneBy([])->getSlug(),
            '/recettes/'.self::em()->getRepository(Recette::class)->findOneBy([])->getSlug(),
            '/boutique/'.self::em()->getRepository(Produit::class)->findOneBy([])->getSlug(),
        ] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
    }

    public function testEspaceCompteDemandeConnexion(): void
    {
        $this->client->request('GET', '/compte');
        self::assertResponseRedirects('/connexion');
    }

    public function testPagesDuCompte(): void
    {
        $this->client->loginUser(self::utilisateur('sophie@exemple.fr'));
        foreach (['/compte', '/compte/reservations', '/compte/commandes', '/compte/cartes-cadeaux', '/compte/informations', '/compte/profils/ajouter', '/profils'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
        // Le détail d'une de ses réservations.
        $this->client->request('GET', '/compte/reservations');
        $this->client->click($this->client->getCrawler()->selectLink('Détail')->link());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h2', 'Participants');
    }

    /** Chaque profil est une carte de la grille, et ses actions restent groupées sur sa ligne dans l'espace parent. */
    public function testProfilsRangesEnGrille(): void
    {
        $sophie = self::utilisateur('sophie@exemple.fr');
        $this->client->loginUser($sophie);
        $nombre = \count($sophie->getProfils());

        $page = $this->client->request('GET', '/profils');
        self::assertCount($nombre + 1, $page->filter('.profils-grille > li'));
        self::assertCount($nombre, $page->filter('.profils-grille form .profil-carte__avatar'));

        self::assertSame('🦊', $page->filter('.profils-grille form .profil-carte__avatar')->eq(1)->text());

        $compte = $this->client->request('GET', '/compte');
        self::assertCount($nombre, $compte->filter('.famille-profils > li .famille-profil__actions'));
        self::assertSame('🦊', $compte->filter('.famille-profils .compte__initiale')->eq(1)->text());
    }

    public function testReservationEnTroisEtapes(): void
    {
        $this->client->loginUser(self::utilisateur('lucas@exemple.fr'));
        $creneau = self::creneauPresqueComplet();
        $enfant = self::em()->getRepository(Tarif::class)->findOneBy(['code' => 'enfant'])->getId();

        // Étape 1 : une formule enfant, un participant ajouté à la main.
        $this->client->request('GET', '/reservation/creneau/'.$creneau->getId());
        self::assertResponseIsSuccessful();
        $this->client->submitForm('Continuer', [
            "formules[$enfant]" => 1,
            'autres[0][prenom]' => 'Mila',
            'autres[0][type]' => 'enfant',
            'autres[0][age]' => 8,
        ]);
        self::assertResponseRedirects('/reservation/creneau/'.$creneau->getId().'/recapitulatif');

        // Étape 2 : code partenaire.
        $this->client->followRedirect();
        $this->client->submitForm('Appliquer', ['code' => 'coachjulie']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.message-success', 'COACHJULIE');
        self::assertSelectorTextContains('.reservation__total', '40,80 €'); // 48 € - 15 %

        // Étape 3 : paiement simulé, carte refusée puis acceptée.
        $this->client->clickLink('Aller au paiement (40,80 €)');
        $champs = ['paiement[titulaire]' => 'Lucas Martin', 'paiement[expiration]' => '12/30', 'paiement[cvc]' => '123', 'paiement[conditions]' => true];
        $this->client->submitForm('Confirmer la réservation (40,80 €)', $champs + ['paiement[numero]' => '4000 0000 0000 0002']);
        self::assertSelectorTextContains('.message-error', 'refusé');
        $this->client->submitForm('Confirmer la réservation (40,80 €)', $champs + ['paiement[numero]' => '4242 4242 4242 4242']);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorTextContains('.message-success', 'Réservation confirmée');
        self::assertSelectorTextContains('h1', 'C\'est réservé !');
        self::assertEmailCount(1);
    }

    public function testZoneEnfantsVerrouilleeParLeCodeParent(): void
    {
        $sophie = self::utilisateur('sophie@exemple.fr');
        $this->client->loginUser($sophie);
        $lena = $sophie->getProfilsEnfants()[0];

        $this->entrerDansLaZone($lena->getId());
        $this->client->followRedirect();
        self::assertSelectorTextContains('header', 'Salut '.$lena->getPrenom());
        self::assertSelectorTextSame('.e-entete__avatar', $lena->getAvatar());
        self::assertSelectorTextContains('h1', $lena->getPrenom());

        // Une page hors de la zone renvoie vers « Quitter ».
        $this->client->request('GET', '/boutique');
        self::assertResponseRedirects('/enfants/quitter');

        $this->client->request('GET', '/enfants/quitter');
        $this->client->submitForm('Valider', ['code' => '0000']);
        self::assertSelectorTextContains('.e-code__erreur', 'pas le bon code');
        $this->client->submitForm('Valider', ['code' => '1234']);
        self::assertResponseRedirects('/espace');

        $this->client->request('GET', '/boutique');
        self::assertResponseIsSuccessful();
    }

    public function testRecetteTermineeDonneUnBadge(): void
    {
        $sophie = self::utilisateur('sophie@exemple.fr');
        $this->client->loginUser($sophie);
        $theo = array_values(array_filter($sophie->getProfilsEnfants(), static fn ($p) => $p->getBadgesObtenus()->isEmpty()))[0];
        $recette = self::em()->getRepository(Recette::class)->findOneBy(['visibleEnfants' => true]);
        $nbEtapes = $recette->getEtapes()->count();

        $this->entrerDansLaZone($theo->getId());
        $this->client->request('GET', '/enfants/recettes/'.$recette->getSlug().'/etape/'.$nbEtapes);
        $this->client->submitForm('J\'ai fini !');
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Bravo '.$theo->getPrenom());
        if ($recette->getBadge()) {
            self::assertSelectorTextContains('.e-bravo .b-chapeau', $recette->getBadge()->getNom());
        }
    }

    public function testAchatBoutique(): void
    {
        $this->client->loginUser(self::utilisateur('nora@exemple.fr'));
        $produit = self::em()->getRepository(Produit::class)->findOneBy(['slug' => 'carnet-recettes']);
        $stock = $produit->getStock();

        $this->client->request('GET', '/boutique/carnet-recettes');
        $this->client->submitForm('Ajouter au panier', ['quantite' => 2]);
        $this->client->request('GET', '/commande');
        $this->client->submitForm('Payer '.number_format($produit->getPrix() * 2 / 100, $produit->getPrix() % 100 ? 2 : 0, ',', ' ').' €', [
            'paiement[titulaire]' => 'Nora', 'paiement[numero]' => '4242424242424242', 'paiement[expiration]' => '01/31', 'paiement[cvc]' => '999', 'paiement[conditions]' => true,
        ]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Merci');

        self::em()->clear();
        self::assertSame($stock - 2, self::em()->getRepository(Produit::class)->findOneBy(['slug' => 'carnet-recettes'])->getStock());
    }

    public function testEntreeEnfantsSansDemanderLAge(): void
    {
        // Sans profil enfant, on entre tout de suite en mode « À deux », sans écran de choix.
        $this->client->request('GET', '/enfants');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.portes-fouet');
        self::assertSelectorTextContains('.e-mode [aria-pressed="true"]', 'À deux');

        // L'enfant passe en « tout seul » sans quitter la page où il est.
        $crawler = $this->client->request('GET', '/enfants/recettes');
        $this->client->submit($crawler->selectButton('Tout seul')->form());
        self::assertResponseRedirects('/enfants/recettes');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.e-mode [aria-pressed="true"]', 'Tout seul');

        // L'accueil n'affiche plus de bandeau de retour.
        $this->client->request('GET', '/');
        self::assertSelectorNotExists('.retour-porte');
    }

    public function testLAccueilNommeLesDeuxEspacesDesLArrivee(): void
    {
        $this->client->request('GET', '/');

        self::assertSelectorCount(2, '.piece-choix__bouton');
        self::assertSelectorTextContains('.piece-choix__bouton[data-index="0"]', 'Les enfants');
        self::assertSelectorTextContains('.piece-choix__bouton[data-index="1"]', 'Les grands');
        self::assertSelectorExists('.piece-choix__bouton[aria-pressed="true"][data-index="0"]');
    }

    public function testLeTitreDeLAccueilDitCeQuEstLeLieu(): void
    {
        $this->client->request('GET', '/');

        self::assertSelectorTextSame('h1', 'Atelier de pâtisserie healthy à Troyes');
        self::assertSelectorExists('.piece__face--dos .czlogo[data-svg*="poulpe-parent"]');
    }

    public function testLaPageDesGrandsMontreLePoulpeParent(): void
    {
        $this->client->request('GET', '/entre-grands');

        self::assertSelectorExists('#heroLogo[data-svg*="poulpe-parent"]');
    }

    public function testLEnTeteMontreLeCompteConnecte(): void
    {
        $this->client->request('GET', '/ateliers');
        self::assertSelectorNotExists('.a-entete__compte--moi');

        $this->client->loginUser(self::utilisateur('sophie@exemple.fr'));
        $this->client->request('GET', '/ateliers');

        self::assertSelectorTextContains('.a-entete__compte--moi .a-entete__prenom', 'Sophie');
        self::assertSelectorTextContains('.a-entete__compte--moi .a-entete__initiale', '👩');
        self::assertSelectorTextContains('.a-entete__compte--moi .b-cache', 'Sophie Martin');
    }

    public function testPageIntrouvableALaDa(): void
    {
        $this->client->request('GET', '/cette-page-n-existe-pas');
        self::assertResponseStatusCodeSame(404);
    }

    private function entrerDansLaZone(int $profil): void
    {
        $crawler = $this->client->request('GET', '/enfants');
        $this->client->submit($crawler->filter(\sprintf('button[name="profil"][value="%d"]', $profil))->form());
    }

    public function testReservationGuideeEnModeConfort(): void
    {
        $this->client->getCookieJar()->set(new \Symfony\Component\BrowserKit\Cookie('confort', '1'));
        $this->client->loginUser(self::utilisateur('sophie@exemple.fr'));

        $this->client->request('GET', '/');
        self::assertSelectorTextContains('h1', 'que souhaitez-vous faire');

        $crawler = $this->client->request('GET', '/confort/reserver');
        $crawler = $this->client->submit($crawler->selectButton('Suivant')->form(['formule' => 'grand_parent_enfant']));
        self::assertSelectorTextContains('h1', 'Quel jour vous convient');
        $this->client->submit($crawler->selectButton('Suivant')->form());
        self::assertResponseRedirects();
        $this->client->followRedirect();
        // La suite est la réservation habituelle, avec la formule choisie déjà comptée.
        self::assertSelectorExists('.reservation__formule input[value="1"]');
    }
}

<?php

namespace App\Tests\Controller;

use App\Entity\Profil;
use App\Entity\Recette;
use App\Entity\Utilisateur;
use App\Tests\BaseDeDemo;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Un enfant sans profil garde les badges qu'il gagne jusqu'à ce qu'un parent lui crée un profil.
 * Le bouton parent mène à l'inscription (sans compte) ou à l'ajout du profil (avec compte), puis ramène dans la zone.
 */
final class BadgesSansCompteTest extends WebTestCase
{
    use BaseDeDemo;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::chargerBase(self::$kernel);
    }

    public function testLeBadgeGagneSansCompteEstGardePuisDonneAuProfilCree(): void
    {
        $recette = $this->recetteAvecBadge();
        $badge = $recette->getBadge()->getNom();

        $this->finirLaRecette($recette);
        self::assertSelectorTextContains('.e-bravo .b-chapeau', $badge);
        self::assertSelectorExists('.e-garder a[href="/enfants/garder-mes-badges"]');
        self::assertSelectorTextContains('.e-garder', 'Parent : créer un compte');

        $page = $this->client->request('GET', '/enfants/badges');
        self::assertSelectorTextContains('.e-boite__case.est-en-attente', $badge);
        $attente = $page->filter('.e-boite__case.est-en-attente')->count();
        self::assertSelectorTextContains('.e-garder', $attente.' badge'.($attente > 1 ? 's t\'attendent' : ' t\'attend'));

        $this->client->request('GET', '/enfants/garder-mes-badges');
        self::assertResponseRedirects('/inscription');
        $this->client->followRedirect();
        self::assertSelectorTextContains('main', 'Votre enfant a gagné des badges');
        $this->client->submitForm('Créer mon compte', [
            'inscription[prenom]' => 'Hélène', 'inscription[nom]' => 'Petit', 'inscription[email]' => 'helene@exemple.fr',
            'inscription[motDePasse][first]' => 'Gouter2026!', 'inscription[motDePasse][second]' => 'Gouter2026!',
        ]);
        self::assertResponseRedirects('/compte/profils/ajouter');

        $this->ajouterLeProfil('Malo');
        self::assertResponseRedirects('/enfants/badges');
        $this->client->followRedirect();
        self::assertSelectorTextContains('header', 'Salut Malo');
        self::assertSelectorTextContains('.e-boite__case.est-gagne', $badge);
        self::assertSelectorNotExists('.e-garder');
        self::assertSelectorNotExists('.est-en-attente');

        $malo = self::em()->getRepository(Profil::class)->findOneBy(['prenom' => 'Malo']);
        self::assertCount(1, $malo->getRecettesTerminees());
        self::assertContains($recette->getBadge()->getId(), $malo->getBadgesObtenus()->map(static fn ($o) => $o->getBadge()->getId())->toArray());
        self::assertCount($attente, $malo->getBadgesObtenus());
    }

    public function testUnParentConnecteSansProfilEnfantVaDirectementALAjout(): void
    {
        $this->client->loginUser(self::utilisateur('lucas@exemple.fr'));
        self::assertSame([], self::utilisateur('lucas@exemple.fr')->getProfilsEnfants());

        $this->finirLaRecette($this->recetteAvecBadge());
        self::assertSelectorTextContains('.e-garder', 'Parent : créer son profil');
        self::assertSelectorTextNotContains('.e-bravo', 'un parent doit se connecter');

        $this->client->request('GET', '/enfants/garder-mes-badges');
        self::assertResponseRedirects('/compte/profils/ajouter');
    }

    public function testAvecUnCodeParentLeBoutonDemandeLeCode(): void
    {
        $lucas = self::utilisateur('lucas@exemple.fr');
        $lucas->setCodeParent(self::getContainer()->get('security.password_hasher_factory')->getPasswordHasher(Utilisateur::class)->hash('4321'));
        self::em()->flush();
        $this->client->loginUser($lucas);
        $this->client->request('GET', '/enfants');

        $this->client->request('GET', '/enfants/garder-mes-badges');
        self::assertResponseIsSuccessful();
        $this->client->submitForm('Valider', ['code' => '4321']);
        self::assertResponseRedirects('/compte/profils/ajouter');
    }

    private function recetteAvecBadge(): Recette
    {
        foreach (self::em()->getRepository(Recette::class)->findBy(['visibleEnfants' => true]) as $recette) {
            if ($recette->getBadge()) {
                return $recette;
            }
        }
        self::fail('Aucune recette enfant avec un badge dans la base de démo.');
    }

    private function finirLaRecette(Recette $recette): void
    {
        $this->client->request('GET', '/enfants');
        $this->client->request('GET', '/enfants/recettes/'.$recette->getSlug().'/etape/'.$recette->getEtapes()->count());
        $this->client->submitForm('J\'ai fini !');
        $this->client->followRedirect();
    }

    private function ajouterLeProfil(string $prenom): void
    {
        $this->client->request('GET', '/compte/profils/ajouter');
        $this->client->submitForm('Ajouter ce membre', [
            'profil[prenom]' => $prenom,
            'profil[type]' => Profil::TYPE_ENFANT,
            'profil[dateNaissance]' => (new \DateTimeImmutable('-7 years'))->format('Y-m-d'),
            'profil[avatar]' => '🐸',
        ]);
    }
}

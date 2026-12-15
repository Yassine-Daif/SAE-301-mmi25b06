<?php

namespace App\Tests\Controller;

use App\Entity\Activite;
use App\Entity\Creneau;
use App\Tests\BaseDeDemo;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Planning des créneaux du back-office : ajout, déplacement et suppression depuis la grille de la semaine. */
final class PlanningTest extends WebTestCase
{
    use BaseDeDemo;

    private KernelBrowser $client;
    private string $jeton;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::chargerBase(self::$kernel);
        $this->client->loginUser(self::utilisateur('gerant@chouzy.fr'));
        $crawler = $this->client->request('GET', '/admin/creneau/planning?semaine='.$this->mardiProchain()->format('Y-m-d'));
        self::assertResponseIsSuccessful();
        $this->jeton = $crawler->filter('#planning')->attr('data-jeton');
    }

    private function mardiProchain(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('tuesday next week');
    }

    private function poster(string $url, array $donnees): array
    {
        $this->client->request('POST', $url, server: ['HTTP_X_JETON' => $this->jeton, 'CONTENT_TYPE' => 'application/json'], content: json_encode($donnees));

        return json_decode($this->client->getResponse()->getContent(), true);
    }

    private function activite(string $titre): Activite
    {
        return self::em()->getRepository(Activite::class)->findOneBy(['titre' => $titre]);
    }

    public function testLaGrilleAfficheLesCreneauxEtLeVendredi(): void
    {
        self::assertSelectorExists('.planning__bloc');
        self::assertSelectorTextContains('.planning__jour--ferme', 'Jour de préparation');
    }

    public function testAjouterPuisSupprimerUnCreneau(): void
    {
        $mardi = $this->mardiProchain()->format('Y-m-d');
        $reponse = $this->poster('/admin/creneau/planning/ajouter', ['activite' => $this->activite('Bûche moins sucrée')->getId(), 'debut' => "$mardi 10:00", 'capacite' => 6]);
        self::assertResponseIsSuccessful();
        self::assertSame('Créneau ajouté.', $reponse['message']);

        $creneau = self::em()->getRepository(Creneau::class)->findOneBy(['debut' => new \DateTimeImmutable("$mardi 10:00")]);
        self::assertSame(6, $creneau->getCapacite());
        self::assertSame("$mardi 12:30", $creneau->getFin()->format('Y-m-d H:i'));

        $this->poster('/admin/creneau/'.$creneau->getId().'/supprimer', []);
        self::assertResponseIsSuccessful();
        self::em()->clear();
        self::assertNull(self::em()->find(Creneau::class, $creneau->getId()));
    }

    public function testPasDeCreneauLeVendredi(): void
    {
        $vendredi = $this->mardiProchain()->modify('+3 days')->format('Y-m-d');
        $reponse = $this->poster('/admin/creneau/planning/ajouter', ['activite' => $this->activite('Bûche moins sucrée')->getId(), 'debut' => "$vendredi 10:00", 'capacite' => 6]);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('préparations', $reponse['erreur']);
    }

    public function testDeplacerSurUnAutreCreneauEstRefuse(): void
    {
        // La soirée du mardi 19 h n'a pas de réservation ; la bûche du jeudi est à 19 h.
        $soiree = self::em()->getRepository(Creneau::class)->findOneBy(['activite' => $this->activite('Soirée avec une diététicienne')], ['debut' => 'DESC']);
        $buche = self::em()->getRepository(Creneau::class)->findOneBy(['activite' => $this->activite('Bûche moins sucrée')], ['debut' => 'DESC']);
        $avant = $soiree->getDebut();

        $reponse = $this->poster('/admin/creneau/'.$soiree->getId().'/deplacer', ['debut' => $buche->getDebut()->format('Y-m-d H:i')]);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('chevauche', $reponse['erreur']);
        self::em()->clear();
        self::assertEquals($avant, self::em()->find(Creneau::class, $soiree->getId())->getDebut());
    }

    public function testDeplacerUnCreneauLibre(): void
    {
        $soiree = self::em()->getRepository(Creneau::class)->findOneBy(['activite' => $this->activite('Soirée avec une diététicienne')], ['debut' => 'DESC']);
        $nouveau = $soiree->getDebut()->setTime(17, 0);

        $this->poster('/admin/creneau/'.$soiree->getId().'/deplacer', ['debut' => $nouveau->format('Y-m-d H:i')]);

        self::assertResponseIsSuccessful();
        self::em()->clear();
        $apres = self::em()->find(Creneau::class, $soiree->getId());
        self::assertSame('17:00', $apres->getDebut()->format('H:i'));
        self::assertSame('19:00', $apres->getFin()->format('H:i'));
    }

    public function testUnCreneauReserveNeBougePas(): void
    {
        $creneau = self::creneauPresqueComplet();
        $reponse = $this->poster('/admin/creneau/'.$creneau->getId().'/deplacer', ['debut' => $creneau->getDebut()->setTime(10, 0)->format('Y-m-d H:i')]);

        self::assertResponseStatusCodeSame(409);
        self::assertStringContainsString('réservations', $reponse['erreur']);
    }

    public function testSansJetonLeChangementEstRefuse(): void
    {
        $this->jeton = 'faux';
        $this->client->request('POST', '/admin/creneau/planning/ajouter', server: ['HTTP_X_JETON' => 'faux', 'CONTENT_TYPE' => 'application/json'], content: '{}');

        self::assertResponseStatusCodeSame(403);
    }
}

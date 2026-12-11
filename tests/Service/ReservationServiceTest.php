<?php

namespace App\Tests\Service;

use App\Entity\Reservation;
use App\Entity\Tarif;
use App\Service\ReservationService;
use App\Service\TarifCalculateur;
use App\Tests\BaseDeDemo;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Les règles de réservation, testées directement sur le service. */
final class ReservationServiceTest extends KernelTestCase
{
    use BaseDeDemo;

    private ReservationService $service;
    private TarifCalculateur $calculateur;

    protected function setUp(): void
    {
        self::bootKernel();
        self::chargerBase(self::$kernel);
        $this->service = self::getContainer()->get(ReservationService::class);
        $this->calculateur = self::getContainer()->get(TarifCalculateur::class);
    }

    private function tarif(string $code): Tarif
    {
        return self::em()->getRepository(Tarif::class)->findOneBy(['code' => $code]);
    }

    public function testReductionDeuxiemeEnfant(): void
    {
        $creneau = self::creneauPresqueComplet();
        $devis = $this->calculateur->calculer($creneau, [$this->tarif('enfant')->getId() => 2]);

        // 2 × 48 € = 96 €, -10 % sur le 2e enfant = -4,80 €.
        self::assertSame(9600, $devis['brut']);
        self::assertSame(480, $devis['reduction']);
        self::assertSame(9120, $devis['total']);
        self::assertSame(2, $devis['nbPlaces']);
    }

    public function testPlacesInsuffisantes(): void
    {
        $creneau = self::creneauPresqueComplet();
        self::assertSame(2, $creneau->getPlacesRestantes());

        $devis = $this->calculateur->calculer($creneau, [$this->tarif('enfant')->getId() => 3]);
        self::assertStringContainsString('Il ne reste que 2 places', $this->service->placesManquantes($creneau, $devis));
    }

    public function testAgeMinimumEtNombreDeParticipants(): void
    {
        $creneau = self::creneauPresqueComplet();
        $devis = $this->calculateur->calculer($creneau, [$this->tarif('enfant')->getId() => 1]);

        $erreurs = $this->service->verifierRegles($creneau, $devis, [['profil' => null, 'prenom' => 'Zoé', 'enfant' => true, 'age' => 4]]);
        self::assertContains('Zoé aura 4 ans : cet atelier est à partir de 6 ans.', $erreurs);

        $erreurs = $this->service->verifierRegles($creneau, $devis, [
            ['profil' => null, 'prenom' => 'Zoé', 'enfant' => true, 'age' => 7],
            ['profil' => null, 'prenom' => 'Max', 'enfant' => true, 'age' => 7],
        ]);
        self::assertStringContainsString('prévues pour 1 enfant et 0 adulte', $erreurs[0]);
    }

    public function testReservationPuisDernierePlaceRefusee(): void
    {
        $creneau = self::creneauPresqueComplet();
        $enfant = $this->tarif('enfant')->getId();
        $participants = [
            ['profil' => null, 'prenom' => 'Zoé', 'enfant' => true, 'age' => 7],
            ['profil' => null, 'prenom' => 'Max', 'enfant' => true, 'age' => 9],
        ];

        $reservation = $this->service->creer(self::utilisateur('lucas@exemple.fr'), $creneau, [$enfant => 2], $participants, null, null, null, Reservation::PAIEMENT_CARTE);
        self::assertSame(Reservation::STATUT_CONFIRMEE, $reservation->getStatut());
        self::assertSame(0, $creneau->getPlacesRestantes());

        $this->expectException(\DomainException::class);
        $this->service->creer(self::utilisateur('nora@exemple.fr'), $creneau, [$enfant => 1], [$participants[0]], null, null, null, Reservation::PAIEMENT_CARTE);
    }

    public function testAnnulationProposeLaPlaceAuPremierDeLaListe(): void
    {
        $creneau = self::creneauComplet();
        [$martine, $lucas] = $creneau->getListeAttente();
        $confirmee = $creneau->getReservationsOccupantes()[0];

        $this->service->annuler($confirmee, true);

        self::assertSame(Reservation::STATUT_PLACE_PROPOSEE, $martine->getStatut());
        self::assertNotNull($martine->getExpirationProposition());
        self::assertSame(Reservation::STATUT_LISTE_ATTENTE, $lucas->getStatut());
        self::assertSame(1, $lucas->getPositionAttente());

        $this->service->confirmerPlace($martine, Reservation::PAIEMENT_SUR_PLACE);
        self::assertSame(Reservation::STATUT_SUR_PLACE, $martine->getStatut());
    }

    public function testUnSeulReport(): void
    {
        $sophie = self::utilisateur('sophie@exemple.fr');
        $reservation = self::em()->getRepository(Reservation::class)->findOneBy(['remarques' => 'Allergie aux noix']);
        $cibles = $this->service->creneauxPourReport($reservation, self::getContainer()->get(\App\Repository\CreneauRepository::class)->findPourReport($reservation->getCreneau()));
        self::assertNotEmpty($cibles);

        $this->service->reporter($reservation, $cibles[0]);
        self::assertSame($cibles[0], $reservation->getCreneau());
        self::assertSame($sophie, $reservation->getUtilisateur());
        self::assertFalse($reservation->isReportable());
    }
}

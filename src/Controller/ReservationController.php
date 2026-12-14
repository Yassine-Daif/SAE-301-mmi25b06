<?php

namespace App\Controller;

use App\Entity\Creneau;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use App\Form\PaiementType;
use App\Repository\CarteCadeauRepository;
use App\Repository\CreneauRepository;
use App\Repository\ReductionRepository;
use App\Service\PaiementSimule;
use App\Service\ReservationService;
use App\Service\TarifCalculateur;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Réservation en 3 étapes (wireframes « Réservation · Étape 1/2/3 sur 3 ») :
 *   1. Participants : formules × quantité, puis qui vient (profils de la famille ou autres personnes) ;
 *   2. Récapitulatif : tout en clair, code partenaire ou carte cadeau, conditions d'annulation ;
 *   3. Paiement simulé (carte, carte cadeau ou sur place).
 * Entre les étapes, la saisie est gardée en session (le « brouillon ») ; la réservation n'est écrite
 * en base qu'à la fin. Toutes les règles sont dans ReservationService, ce contrôleur ne fait qu'enchaîner.
 */
#[Route('/reservation')]
#[IsGranted('ROLE_USER')]
final class ReservationController extends AbstractController
{
    public const ETAPES = ['Participants', 'Récapitulatif', 'Paiement'];

    public function __construct(
        private readonly ReservationService $service,
        private readonly TarifCalculateur $calculateur,
        private readonly ReductionRepository $reductions,
        private readonly CarteCadeauRepository $cartes,
    ) {
    }

    #[Route('/creneau/{id}', name: 'app_reservation_participants', requirements: ['id' => '\d+'])]
    public function participants(Creneau $creneau, Request $request): Response
    {
        $this->service->expirerPropositions();
        if (!$creneau->isReservable()) {
            $this->addFlash('warning', 'Les réservations sont closes pour ce créneau.');

            return $this->redirectToRoute('app_atelier', ['slug' => $creneau->getActivite()->getSlug()]);
        }
        $brouillon = $this->brouillon($request, $creneau);
        $erreurs = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('reservation', $request->getPayload()->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $brouillon = $this->lireSaisie($request, $creneau);
            $devis = $this->calculateur->calculer($creneau, $brouillon['formules']);
            $erreurs = $this->service->verifierRegles($creneau, $devis, $brouillon['participants']);
            $manque = $this->service->placesManquantes($creneau, $devis);
            if (!$erreurs && $manque && !$creneau->isListeAttenteOuverte()) {
                $erreurs[] = $manque.' La liste d\'attente est pleine.';
            }
            if (!$erreurs) {
                $brouillon['attente'] = null !== $manque;
                $request->getSession()->set($this->cle($creneau), $brouillon);
                if ($manque) {
                    $this->addFlash('warning', $manque.' Vous pouvez rejoindre la liste d\'attente, sans payer.');
                }

                return $this->redirectToRoute('app_reservation_recapitulatif', ['id' => $creneau->getId()]);
            }
        }

        /** @var Utilisateur $client */
        $client = $this->getUser();

        return $this->render('reservation/participants.html.twig', [
            'creneau' => $creneau,
            'brouillon' => $brouillon,
            'erreurs' => $erreurs,
            'profils' => $client->getProfils(),
            'etapes' => self::ETAPES,
        ]);
    }

    #[Route('/creneau/{id}/recapitulatif', name: 'app_reservation_recapitulatif', requirements: ['id' => '\d+'])]
    public function recapitulatif(Creneau $creneau, Request $request): Response
    {
        $brouillon = $request->getSession()->get($this->cle($creneau));
        if (!$brouillon) {
            return $this->redirectToRoute('app_reservation_participants', ['id' => $creneau->getId()]);
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('reservation', $request->getPayload()->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $action = $request->getPayload()->getString('action');
            if ('code' === $action) {
                $brouillon = $this->appliquerCode($brouillon, $request->getPayload()->getString('code'));
            } elseif ('retirer' === $action) {
                $brouillon['code'] = $brouillon['carte'] = null;
            } elseif ('attente' === $action && $brouillon['attente']) {
                return $this->enregistrer($request, $creneau, $brouillon, null, true);
            }
            $request->getSession()->set($this->cle($creneau), $brouillon);

            return $this->redirectToRoute('app_reservation_recapitulatif', ['id' => $creneau->getId()]);
        }

        return $this->render('reservation/recapitulatif.html.twig', [
            'creneau' => $creneau,
            'brouillon' => $brouillon,
            'devis' => $this->devis($creneau, $brouillon),
            'etapes' => self::ETAPES,
        ]);
    }

    #[Route('/creneau/{id}/paiement', name: 'app_reservation_paiement', requirements: ['id' => '\d+'])]
    public function paiement(Creneau $creneau, Request $request, PaiementSimule $paiement): Response
    {
        $brouillon = $request->getSession()->get($this->cle($creneau));
        if (!$brouillon || $brouillon['attente']) {
            return $this->redirectToRoute('app_reservation_participants', ['id' => $creneau->getId()]);
        }
        $devis = $this->devis($creneau, $brouillon);
        $form = $this->formulairePaiement($devis['aPayer']);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $mode = $this->mode($form, $devis['aPayer']);
            if (Reservation::PAIEMENT_CARTE === $mode && !$paiement->autoriser($form->get('numero')->getData(), $devis['aPayer'])) {
                $this->addFlash('error', 'Paiement refusé par la banque (simulation). Essayez une autre carte ou payez sur place.');
            } else {
                return $this->enregistrer($request, $creneau, $brouillon, $mode, false);
            }
        }

        return $this->render('reservation/paiement.html.twig', [
            'creneau' => $creneau, 'devis' => $devis, 'form' => $form, 'etapes' => self::ETAPES,
        ]);
    }

    #[Route('/{numero}', name: 'app_reservation_detail', requirements: ['numero' => 'RES-[\w-]+'])]
    public function detail(#[MapEntity(mapping: ['numero' => 'numero'])] Reservation $reservation, Request $request): Response
    {
        $this->verifierProprietaire($reservation);
        $this->service->expirerPropositions();

        // Juste après la réservation, on montre l'écran de confirmation (maquette 03) au lieu du détail.
        if ($request->query->has('nouvelle')) {
            return $this->render('reservation/confirmee.html.twig', ['reservation' => $reservation]);
        }

        return $this->render('reservation/detail.html.twig', ['reservation' => $reservation]);
    }

    #[Route('/{numero}/annuler', name: 'app_reservation_annuler', requirements: ['numero' => 'RES-[\w-]+'], methods: ['POST'])]
    public function annuler(#[MapEntity(mapping: ['numero' => 'numero'])] Reservation $reservation, Request $request): Response
    {
        $this->verifierProprietaire($reservation);
        if (!$this->isCsrfTokenValid('annuler'.$reservation->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $this->addFlash('success', $this->service->annuler($reservation));
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_reservation_detail', ['numero' => $reservation->getNumero()]);
    }

    #[Route('/{numero}/reporter', name: 'app_reservation_reporter', requirements: ['numero' => 'RES-[\w-]+'])]
    public function reporter(#[MapEntity(mapping: ['numero' => 'numero'])] Reservation $reservation, Request $request, CreneauRepository $creneaux): Response
    {
        $this->verifierProprietaire($reservation);
        if (!$reservation->isReportable()) {
            $this->addFlash('warning', 'Cette réservation ne peut plus être reportée.');

            return $this->redirectToRoute('app_reservation_detail', ['numero' => $reservation->getNumero()]);
        }
        $possibles = $this->service->creneauxPourReport($reservation, $creneaux->findPourReport($reservation->getCreneau()));

        if ($request->isMethod('POST')) {
            $cible = $creneaux->find($request->getPayload()->getInt('creneau'));
            if (!$this->isCsrfTokenValid('reporter', $request->getPayload()->getString('_token')) || !\in_array($cible, $possibles, true)) {
                $this->addFlash('error', 'Choisissez un des créneaux proposés.');
            } else {
                try {
                    $this->service->reporter($reservation, $cible);
                    $this->addFlash('success', 'Report confirmé. Vous ne pourrez plus reporter cette réservation.');

                    return $this->redirectToRoute('app_reservation_detail', ['numero' => $reservation->getNumero()]);
                } catch (\DomainException $e) {
                    $this->addFlash('error', $e->getMessage());
                }
            }
        }

        return $this->render('reservation/reporter.html.twig', ['reservation' => $reservation, 'possibles' => $possibles]);
    }

    /** Une place s'est libérée pour quelqu'un de la liste d'attente : il confirme et paie. */
    #[Route('/{numero}/confirmer-place', name: 'app_reservation_confirmer_place', requirements: ['numero' => 'RES-[\w-]+'])]
    public function confirmerPlace(#[MapEntity(mapping: ['numero' => 'numero'])] Reservation $reservation, Request $request, PaiementSimule $paiement): Response
    {
        $this->verifierProprietaire($reservation);
        $this->service->expirerPropositions();
        if (Reservation::STATUT_PLACE_PROPOSEE !== $reservation->getStatut()) {
            $this->addFlash('warning', 'Cette proposition n\'est plus valable.');

            return $this->redirectToRoute('app_reservation_detail', ['numero' => $reservation->getNumero()]);
        }
        $form = $this->formulairePaiement($reservation->getMontantTotal());
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $mode = $this->mode($form, $reservation->getMontantTotal());
            if (Reservation::PAIEMENT_CARTE === $mode && !$paiement->autoriser($form->get('numero')->getData(), $reservation->getMontantTotal())) {
                $this->addFlash('error', 'Paiement refusé par la banque (simulation).');
            } else {
                try {
                    $this->service->confirmerPlace($reservation, $mode);
                    $this->addFlash('success', 'C\'est confirmé, votre place est réservée.');
                } catch (\DomainException $e) {
                    $this->addFlash('error', $e->getMessage());
                }

                return $this->redirectToRoute('app_reservation_detail', ['numero' => $reservation->getNumero()]);
            }
        }

        return $this->render('reservation/confirmer_place.html.twig', ['reservation' => $reservation, 'form' => $form]);
    }

    // ------------------------------------------------------------------ outils

    private function enregistrer(Request $request, Creneau $creneau, array $brouillon, ?string $mode, bool $listeAttente): Response
    {
        /** @var Utilisateur $client */
        $client = $this->getUser();
        try {
            $reservation = $this->service->creer(
                $client, $creneau, $brouillon['formules'], $brouillon['participants'], $brouillon['remarques'],
                $brouillon['code'] ? $this->reductions->findParCode($brouillon['code']) : null,
                $brouillon['carte'] ? $this->cartes->findOneBy(['code' => $brouillon['carte']]) : null,
                $mode, $listeAttente,
            );
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());

            return $this->redirectToRoute('app_reservation_participants', ['id' => $creneau->getId()]);
        }
        $request->getSession()->remove($this->cle($creneau));
        $this->addFlash('success', $listeAttente
            ? \sprintf('Vous êtes inscrit en liste d\'attente (%de). Si une place se libère, vous recevrez un e-mail et aurez 2 heures pour confirmer.', $reservation->getPositionAttente())
            : 'Réservation confirmée ! Un e-mail récapitulatif vous a été envoyé.');

        // « nouvelle » affiche l'écran de confirmation, une seule fois, juste après la réservation.
        return $this->redirectToRoute('app_reservation_detail', ['numero' => $reservation->getNumero(), 'nouvelle' => 1]);
    }

    /** Relit le formulaire de l'étape 1 et le transforme en brouillon (formules + participants). */
    private function lireSaisie(Request $request, Creneau $creneau): array
    {
        /** @var Utilisateur $client */
        $client = $this->getUser();
        $saisie = $request->getPayload()->all();

        $formules = [];
        foreach ((array) ($saisie['formules'] ?? []) as $tarifId => $quantite) {
            $formules[(int) $tarifId] = max(0, min(10, (int) $quantite));
        }

        $participants = [];
        $choisis = array_map('intval', (array) ($saisie['profils'] ?? []));
        foreach ($client->getProfils() as $profil) {
            if (\in_array($profil->getId(), $choisis, true)) {
                $participants[] = [
                    'profil' => $profil->getId(),
                    'prenom' => $profil->getPrenom(),
                    'enfant' => $profil->isEnfant(),
                    'age' => $profil->isEnfant() ? ReservationService::ageLe($profil, $creneau) : null,
                ];
            }
        }
        foreach ((array) ($saisie['autres'] ?? []) as $autre) {
            $prenom = trim((string) ($autre['prenom'] ?? ''));
            if ('' !== $prenom) {
                $enfant = 'enfant' === ($autre['type'] ?? '');
                $age = $autre['age'] ?? '';
                $participants[] = ['profil' => null, 'prenom' => mb_substr($prenom, 0, 60), 'enfant' => $enfant, 'age' => $enfant && '' !== $age ? (int) $age : null];
            }
        }

        return [
            'formules' => $formules,
            'participants' => $participants,
            'autres' => array_values(array_filter((array) ($saisie['autres'] ?? []), static fn ($a) => '' !== trim((string) ($a['prenom'] ?? '')))),
            'remarques' => mb_substr(trim((string) ($saisie['remarques'] ?? '')), 0, 1000),
            'code' => null,
            'carte' => null,
            'attente' => false,
        ];
    }

    /** Code saisi au récapitulatif : d'abord un code partenaire, sinon une carte cadeau. */
    private function appliquerCode(array $brouillon, string $saisie): array
    {
        $saisie = mb_strtoupper(trim($saisie));
        if ('' === $saisie) {
            return $brouillon;
        }
        $reduction = $this->reductions->findParCode($saisie);
        if ($reduction) {
            if ($reduction->isUtilisable()) {
                $brouillon['code'] = $reduction->getCode();
                $this->addFlash('success', \sprintf('Code %s appliqué : %s.', $reduction->getCode(), $reduction->getValeurLibelle()));
            } else {
                $this->addFlash('error', 'Ce code n\'est plus valable (date dépassée ou nombre d\'utilisations atteint).');
            }

            return $brouillon;
        }
        $carte = $this->cartes->findOneBy(['code' => $saisie]);
        if ($carte && $carte->isUtilisable()) {
            $brouillon['carte'] = $carte->getCode();
            $this->addFlash('success', \sprintf('Carte cadeau acceptée : solde de %s.', number_format($carte->getSolde() / 100, 2, ',', ' ').' €'));
        } else {
            $this->addFlash('error', match (true) {
                null === $carte => 'Code inconnu. Vérifiez l\'orthographe.',
                $carte->isARegler() => 'Cette carte cadeau n\'est pas encore réglée : elle sera utilisable après son paiement à l\'atelier.',
                default => 'Cette carte cadeau est épuisée ou expirée.',
            });
        }

        return $brouillon;
    }

    private function devis(Creneau $creneau, array $brouillon): array
    {
        return $this->calculateur->calculer(
            $creneau,
            $brouillon['formules'],
            $brouillon['code'] ? $this->reductions->findParCode($brouillon['code']) : null,
            !$brouillon['attente'] && $brouillon['carte'] ? $this->cartes->findOneBy(['code' => $brouillon['carte']]) : null,
        );
    }

    private function formulairePaiement(int $aPayer): \Symfony\Component\Form\FormInterface
    {
        $modes = $aPayer > 0
            ? ['Carte bancaire (simulée)' => Reservation::PAIEMENT_CARTE, 'Sur place, le jour de l\'atelier' => Reservation::PAIEMENT_SUR_PLACE]
            : ['Carte cadeau (rien à payer en plus)' => Reservation::PAIEMENT_CARTE_CADEAU];

        return $this->createForm(PaiementType::class, null, ['modes' => $modes, 'libelle_conditions' => 'J\'accepte les conditions de réservation (annulation et report)']);
    }

    private function mode(\Symfony\Component\Form\FormInterface $form, int $aPayer): string
    {
        return $form->has('mode') ? $form->get('mode')->getData() : ($aPayer > 0 ? Reservation::PAIEMENT_CARTE : Reservation::PAIEMENT_CARTE_CADEAU);
    }

    /** Brouillon en cours pour ce créneau, ou un brouillon vide. */
    private function brouillon(Request $request, Creneau $creneau): array
    {
        return $request->getSession()->get($this->cle($creneau), [
            'formules' => [], 'participants' => [], 'autres' => [], 'remarques' => '', 'code' => null, 'carte' => null, 'attente' => false,
        ]);
    }

    private function cle(Creneau $creneau): string
    {
        return 'reservation_'.$creneau->getId();
    }

    private function verifierProprietaire(Reservation $reservation): void
    {
        if ($reservation->getUtilisateur() !== $this->getUser()) {
            throw $this->createNotFoundException();
        }
    }
}

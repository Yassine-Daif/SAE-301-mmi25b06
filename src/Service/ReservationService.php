<?php

namespace App\Service;

use App\Entity\CarteCadeau;
use App\Entity\Creneau;
use App\Entity\LigneReservation;
use App\Entity\Participant;
use App\Entity\Profil;
use App\Entity\Reduction;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use App\Repository\ReservationRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * TOUTES les règles de réservation sont ici, au même endroit, pour le client comme pour le gérant :
 *  - contraintes du créneau : places, enfants max, âge minimum/maximum, accompagnement, date limite ;
 *  - création (payée, à payer sur place, ou en liste d'attente) ;
 *  - liste d'attente : une place libérée est proposée au premier qui rentre dans les places, 2 h pour confirmer ;
 *  - annulation (gratuite avant le délai, sans remboursement après) et report (une fois).
 *
 * Concurrence : chaque écriture verrouille la ligne du créneau (SELECT … FOR UPDATE) dans une transaction.
 * Deux clients qui veulent la dernière place passent l'un après l'autre : le second voit le créneau complet.
 *
 * @phpstan-type ParticipantSaisi array{profil: ?int, prenom: string, enfant: bool, age: ?int}
 */
final class ReservationService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ReservationRepository $reservations,
        private readonly TarifCalculateur $calculateur,
        private readonly Numerotation $numerotation,
        private readonly Notificateur $notificateur,
    ) {
    }

    /**
     * Vérifie que les formules et les participants respectent les règles de l'atelier.
     * Ne regarde PAS les places (voir placesManquantes), pour pouvoir proposer la liste d'attente.
     *
     * @param array<string, mixed>   $devis        résultat de TarifCalculateur::calculer()
     * @param list<ParticipantSaisi> $participants
     *
     * @return list<string> messages d'erreur, en clair (liste vide = tout va bien)
     */
    public function verifierRegles(Creneau $creneau, array $devis, array $participants): array
    {
        $erreurs = [];
        if (!$creneau->isReservable()) {
            $erreurs[] = 'Les réservations sont closes pour ce créneau (date limite : '.$creneau->getDateLimiteEffective()->format('d/m/Y à H\hi').').';
        }
        if (0 === $devis['nbPlaces']) {
            $erreurs[] = 'Choisissez au moins une formule.';

            return $erreurs;
        }

        $enfants = array_values(array_filter($participants, static fn (array $p) => $p['enfant']));
        $adultes = \count($participants) - \count($enfants);
        if (\count($enfants) !== $devis['nbEnfants'] || $adultes !== $devis['nbAdultes']) {
            $erreurs[] = \sprintf(
                'Vos formules sont prévues pour %s et %s, mais vous avez indiqué %s et %s. Ajustez les formules ou les participants.',
                self::pluriel($devis['nbEnfants'], 'enfant'), self::pluriel($devis['nbAdultes'], 'adulte'),
                self::pluriel(\count($enfants), 'enfant'), self::pluriel($adultes, 'adulte'),
            );
        }

        $ageMin = $creneau->getAgeMinEffectif();
        $ageMax = $creneau->getActivite()->getAgeMax();
        foreach ($enfants as $enfant) {
            if (null === $enfant['age']) {
                $erreurs[] = \sprintf('Indiquez l\'âge de %s.', $enfant['prenom']);
            } elseif (null !== $ageMin && $enfant['age'] < $ageMin) {
                $erreurs[] = \sprintf('%s aura %d ans : cet atelier est à partir de %d ans.', $enfant['prenom'], $enfant['age'], $ageMin);
            } elseif (null !== $ageMax && $enfant['age'] > $ageMax) {
                $erreurs[] = \sprintf('%s aura %d ans : cet atelier est jusqu\'à %d ans.', $enfant['prenom'], $enfant['age'], $ageMax);
            }
        }

        if ($creneau->isAccompagnementObligatoireEffectif() && \count($enfants) > 0 && 0 === $adultes) {
            $erreurs[] = 'Cet atelier se fait avec un adulte : ajoutez un adulte accompagnateur.';
        }

        return $erreurs;
    }

    /** Message si les places (ou les places enfants) ne suffisent pas, sinon null. @param array<string, mixed> $devis */
    public function placesManquantes(Creneau $creneau, array $devis): ?string
    {
        if ($devis['nbPlaces'] > $creneau->getPlacesRestantes()) {
            return 0 === $creneau->getPlacesRestantes()
                ? 'Ce créneau est complet.'
                : \sprintf('Il ne reste que %s sur ce créneau, votre réservation en demande %d.', self::pluriel($creneau->getPlacesRestantes(), 'place'), $devis['nbPlaces']);
        }
        $placesEnfants = $creneau->getPlacesEnfantsRestantes();
        if (null !== $placesEnfants && $devis['nbEnfants'] > $placesEnfants) {
            return \sprintf('Il ne reste que %s pour les enfants sur ce créneau.', self::pluriel($placesEnfants, 'place'));
        }

        return null;
    }

    /**
     * Enregistre la réservation (paiement déjà accepté), ou l'inscription en liste d'attente.
     *
     * @param array<int, int>        $formules
     * @param list<ParticipantSaisi> $participants
     *
     * @throws \DomainException si une règle n'est plus respectée au moment d'enregistrer
     */
    public function creer(
        Utilisateur $client,
        Creneau $creneau,
        array $formules,
        array $participants,
        ?string $remarques,
        ?Reduction $code,
        ?CarteCadeau $carte,
        ?string $modePaiement,
        bool $listeAttente = false,
    ): Reservation {
        $reservation = $this->em->wrapInTransaction(function () use ($client, $creneau, $formules, $participants, $remarques, $code, $carte, $modePaiement, $listeAttente): Reservation {
            $creneau = $this->verrouiller($creneau);
            $devis = $this->calculateur->calculer($creneau, $formules, $code, $listeAttente ? null : $carte);

            if ($erreurs = $this->verifierRegles($creneau, $devis, $participants)) {
                throw new \DomainException(implode(' ', $erreurs));
            }
            $manque = $this->placesManquantes($creneau, $devis);
            if ($listeAttente) {
                if (!$manque) {
                    throw new \DomainException('Bonne nouvelle : des places sont disponibles, vous pouvez réserver directement.');
                }
                if (!$creneau->isListeAttenteOuverte()) {
                    throw new \DomainException('La liste d\'attente de ce créneau est pleine.');
                }
            } elseif ($manque) {
                throw new \DomainException($manque.' Vous pouvez rejoindre la liste d\'attente.');
            }

            $reservation = (new Reservation())
                ->setNumero($this->numerotation->nouveau('RES'))
                ->setUtilisateur($client)
                ->setCreneau($creneau)
                ->setRemarques($remarques ?: null)
                ->setNbPlaces($devis['nbPlaces'])->setNbEnfants($devis['nbEnfants'])
                ->setMontantBrut($devis['brut'])->setMontantReduction($devis['reduction'])->setMontantTotal($devis['total'])
                ->setCodeReduction($code?->getCode());
            foreach ($devis['lignes'] as $ligne) {
                $reservation->addLigne((new LigneReservation())
                    ->setTarif($ligne['tarif'])->setLibelle($ligne['tarif']->getLibelle())
                    ->setQuantite($ligne['quantite'])->setPrixUnitaire($ligne['prixUnitaire']));
            }
            foreach ($participants as $p) {
                $reservation->addParticipant((new Participant())
                    ->setPrenom($p['prenom'])->setEnfant($p['enfant'])->setAge($p['age'])
                    ->setProfil($p['profil'] ? $this->em->getReference(Profil::class, $p['profil']) : null));
            }

            if ($listeAttente) {
                // Rien n'est payé : on paiera si une place se libère.
                $reservation->setStatut(Reservation::STATUT_LISTE_ATTENTE);
            } else {
                $this->encaisser($reservation, $devis['carteCadeau'], $carte, $modePaiement);
                $code?->incrementerUtilisations();
            }
            $creneau->getReservations()->add($reservation);
            $this->em->persist($reservation);

            return $reservation;
        });

        $this->notificateur->envoyer($client->getEmail(),
            $reservation->isConfirmee() ? 'Réservation confirmée : '.$creneau->getActivite()->getTitre() : 'Liste d\'attente : '.$creneau->getActivite()->getTitre(),
            'reservation', ['reservation' => $reservation]);

        return $reservation;
    }

    /** Le client confirme et paie la place qui lui est proposée depuis la liste d'attente. */
    public function confirmerPlace(Reservation $reservation, ?string $modePaiement): void
    {
        $this->em->wrapInTransaction(function () use ($reservation, $modePaiement) {
            $this->verrouiller($reservation->getCreneau());
            $this->em->refresh($reservation);
            if (Reservation::STATUT_PLACE_PROPOSEE !== $reservation->getStatut() || $reservation->getExpirationProposition() < new \DateTimeImmutable()) {
                throw new \DomainException('Cette proposition n\'est plus valable.');
            }
            $this->encaisser($reservation, 0, null, $modePaiement);
            $reservation->setExpirationProposition(null);
        });
        $this->notificateur->envoyer($reservation->getUtilisateur()->getEmail(), 'Réservation confirmée : '.$reservation->getCreneau()->getActivite()->getTitre(), 'reservation', ['reservation' => $reservation]);
    }

    /**
     * Annule une réservation, une inscription en liste d'attente ou une place proposée.
     * Remboursement (simulé) seulement si l'annulation est gratuite, ou si c'est le gérant qui annule.
     *
     * @return string message à afficher
     */
    public function annuler(Reservation $reservation, bool $parLeGerant = false): string
    {
        $message = $this->em->wrapInTransaction(function () use ($reservation, $parLeGerant): string {
            $creneau = $this->verrouiller($reservation->getCreneau());
            $this->em->refresh($reservation);
            if (\in_array($reservation->getStatut(), [Reservation::STATUT_ANNULEE, Reservation::STATUT_EXPIREE], true)) {
                throw new \DomainException('Cette réservation est déjà annulée.');
            }
            if (!$parLeGerant && $creneau->isPasse()) {
                throw new \DomainException('L\'atelier a déjà eu lieu.');
            }

            $occupait = $reservation->occupeDesPlaces();
            $payee = Reservation::STATUT_CONFIRMEE === $reservation->getStatut();
            $gratuite = $parLeGerant || $reservation->isAnnulableGratuitement() || !$reservation->isConfirmee();

            if ($payee && $gratuite) {
                $reservation->setMontantRembourse($reservation->getResteAPayer());
                $reservation->getCarteCadeau()?->setSolde($reservation->getCarteCadeau()->getSolde() + $reservation->getMontantCarteCadeau());
            }
            $reservation->setStatut(Reservation::STATUT_ANNULEE)->setDateAnnulation(new \DateTimeImmutable());

            if ($occupait) {
                $this->liberer($creneau);
            }

            return match (true) {
                !$reservation->getDatePaiement() => 'Votre inscription est annulée.',
                $gratuite && $reservation->getMontantRembourse() > 0 => \sprintf('Réservation annulée. Vous êtes remboursé de %s (simulation).', number_format($reservation->getMontantRembourse() / 100, 2, ',', ' ').' €'),
                $gratuite => 'Réservation annulée sans frais.',
                default => 'Réservation annulée. Le délai d\'annulation gratuite étant passé, elle n\'est pas remboursée.',
            };
        });
        $this->notificateur->envoyer($reservation->getUtilisateur()->getEmail(), 'Annulation : '.$reservation->getCreneau()->getActivite()->getTitre(), 'annulation', ['reservation' => $reservation, 'message' => $message]);

        return $message;
    }

    /** Le gérant encaisse une réservation « à payer sur place » (le jour de l'atelier). */
    public function encaisserSurPlace(Reservation $reservation): void
    {
        if (Reservation::STATUT_SUR_PLACE !== $reservation->getStatut()) {
            throw new \DomainException('Cette réservation n\'est pas à payer sur place.');
        }
        $reservation->setStatut(Reservation::STATUT_CONFIRMEE)->setDatePaiement(new \DateTimeImmutable());
        $this->em->flush();
    }

    /**
     * Le gérant annule un créneau (atelier impossible) : toutes les réservations sont annulées
     * et remboursées, chaque client reçoit un e-mail.
     *
     * @return int nombre de réservations annulées
     */
    public function annulerCreneau(Creneau $creneau): int
    {
        $creneau->setStatut(Creneau::STATUT_ANNULE);
        $this->em->flush();
        $nb = 0;
        foreach ($creneau->getReservations()->toArray() as $reservation) {
            if (!\in_array($reservation->getStatut(), [Reservation::STATUT_ANNULEE, Reservation::STATUT_EXPIREE], true)) {
                $this->annuler($reservation, true);
                ++$nb;
            }
        }

        return $nb;
    }

    /** @return list<Creneau> créneaux où la réservation peut être reportée (même atelier, assez de places, âges OK) */
    public function creneauxPourReport(Reservation $reservation, array $candidats): array
    {
        $devis = ['nbPlaces' => $reservation->getNbPlaces(), 'nbEnfants' => $reservation->getNbEnfants()];

        return array_values(array_filter($candidats, fn (Creneau $c) => $c->isReservable()
            && null === $this->placesManquantes($c, $devis)
            && !$this->agesRefuses($reservation, $c)));
    }

    /** Déplace la réservation sur un autre créneau du même atelier (une fois). */
    public function reporter(Reservation $reservation, Creneau $cible): void
    {
        $this->em->wrapInTransaction(function () use ($reservation, $cible) {
            $ancien = $reservation->getCreneau();
            // Toujours verrouiller dans le même ordre (id croissant) : évite que deux reports se bloquent mutuellement.
            foreach ($ancien->getId() < $cible->getId() ? [$ancien, $cible] : [$cible, $ancien] as $c) {
                $this->verrouiller($c);
            }
            $this->em->refresh($reservation);
            if (!$reservation->isReportable()) {
                throw new \DomainException('Cette réservation ne peut plus être reportée (un seul report gratuit).');
            }
            if ($cible->getActivite() !== $ancien->getActivite() || !$cible->isReservable()) {
                throw new \DomainException('Ce créneau n\'est pas disponible pour un report.');
            }
            if ($manque = $this->placesManquantes($cible, ['nbPlaces' => $reservation->getNbPlaces(), 'nbEnfants' => $reservation->getNbEnfants()])) {
                throw new \DomainException($manque);
            }
            if ($refus = $this->agesRefuses($reservation, $cible)) {
                throw new \DomainException($refus);
            }
            $ancien->getReservations()->removeElement($reservation);
            $reservation->setCreneau($cible)->setNbReports($reservation->getNbReports() + 1);
            $cible->getReservations()->add($reservation);
            $this->liberer($ancien);
        });
        $this->notificateur->envoyer($reservation->getUtilisateur()->getEmail(), 'Report confirmé : '.$cible->getActivite()->getTitre(), 'reservation', ['reservation' => $reservation]);
    }

    /**
     * Des places viennent de se libérer : on les propose, dans l'ordre d'arrivée, aux personnes
     * en liste d'attente dont la réservation rentre dans les places restantes. Elles ont 2 h pour confirmer.
     * À appeler dans une transaction où le créneau est verrouillé.
     */
    public function liberer(Creneau $creneau): void
    {
        if ($creneau->isPasse() || Creneau::STATUT_ANNULE === $creneau->getStatut()) {
            return;
        }
        foreach ($creneau->getListeAttente() as $enAttente) {
            if (null === $this->placesManquantes($creneau, ['nbPlaces' => $enAttente->getNbPlaces(), 'nbEnfants' => $enAttente->getNbEnfants()])) {
                $enAttente->setStatut(Reservation::STATUT_PLACE_PROPOSEE)
                    ->setExpirationProposition(min(new \DateTimeImmutable(Reservation::DELAI_PLACE_PROPOSEE), $creneau->getDebut()));
                $this->notificateur->envoyer($enAttente->getUtilisateur()->getEmail(), 'Une place s\'est libérée : '.$creneau->getActivite()->getTitre(), 'place_proposee', ['reservation' => $enAttente]);
            }
        }
    }

    /**
     * Les places proposées non confirmées à temps expirent et passent au suivant.
     * Pas de tâche planifiée (cron) : c'est vérifié à l'ouverture des pages concernées (fiche, réservation, gestion).
     */
    public function expirerPropositions(): void
    {
        $expirees = $this->reservations->findBy(['statut' => Reservation::STATUT_PLACE_PROPOSEE]);
        $maintenant = new \DateTimeImmutable();
        foreach ($expirees as $reservation) {
            if ($reservation->getExpirationProposition() < $maintenant) {
                $this->em->wrapInTransaction(function () use ($reservation) {
                    $creneau = $this->verrouiller($reservation->getCreneau());
                    $reservation->setStatut(Reservation::STATUT_EXPIREE);
                    $this->liberer($creneau);
                });
            }
        }
    }

    /** Âge du profil le jour de l'atelier. */
    public static function ageLe(Profil $profil, Creneau $creneau): ?int
    {
        return $profil->getAge($creneau->getDebut());
    }

    private function encaisser(Reservation $reservation, int $parCarteCadeau, ?CarteCadeau $carte, ?string $modePaiement): void
    {
        if ($carte && $parCarteCadeau > 0) {
            $carte->setSolde($carte->getSolde() - $parCarteCadeau);
            $reservation->setCarteCadeau($carte)->setMontantCarteCadeau($parCarteCadeau);
        }
        $reste = $reservation->getResteAPayer();
        if ($reste > 0 && Reservation::PAIEMENT_SUR_PLACE === $modePaiement) {
            $reservation->setStatut(Reservation::STATUT_SUR_PLACE)->setModePaiement(Reservation::PAIEMENT_SUR_PLACE);
        } else {
            $reservation->setStatut(Reservation::STATUT_CONFIRMEE)
                ->setModePaiement($reste > 0 ? Reservation::PAIEMENT_CARTE : Reservation::PAIEMENT_CARTE_CADEAU)
                ->setDatePaiement(new \DateTimeImmutable());
        }
    }

    private function agesRefuses(Reservation $reservation, Creneau $creneau): ?string
    {
        $ageMin = $creneau->getAgeMinEffectif();
        foreach ($reservation->getParticipants() as $p) {
            if ($p->isEnfant() && null !== $ageMin && null !== $p->getAge() && $p->getAge() < $ageMin) {
                return \sprintf('%s n\'a pas l\'âge minimum (%d ans) pour ce créneau.', $p->getPrenom(), $ageMin);
            }
        }

        return null;
    }

    /** Verrouille la ligne du créneau jusqu'à la fin de la transaction et relit ses réservations à jour. */
    private function verrouiller(Creneau $creneau): Creneau
    {
        $this->em->lock($creneau, LockMode::PESSIMISTIC_WRITE);
        $this->em->refresh($creneau);
        // La liste en mémoire peut dater d'avant le verrou : on la relit en base.
        $aJour = $this->reservations->findBy(['creneau' => $creneau], ['dateCreation' => 'ASC', 'id' => 'ASC']);
        $creneau->getReservations()->clear();
        foreach ($aJour as $r) {
            $this->em->refresh($r);
            $creneau->getReservations()->add($r);
        }

        return $creneau;
    }

    private static function pluriel(int $n, string $mot): string
    {
        return $n.' '.$mot.($n > 1 ? 's' : '');
    }
}

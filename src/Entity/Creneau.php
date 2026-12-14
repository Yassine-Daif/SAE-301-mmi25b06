<?php

namespace App\Entity;

use App\Repository\CreneauRepository;
use App\Validator\CreneauCoherent;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Une séance datée d'une activité, avec ses propres contraintes :
 * capacité totale, nombre d'enfants maximum, âge minimum, accompagnement,
 * date limite de réservation, délai d'annulation gratuite et taille de la liste d'attente.
 *
 * Les places restantes ne sont pas stockées : elles sont recalculées à partir des réservations,
 * donc toujours à jour (pas de compteur qui pourrait se désynchroniser).
 */
#[ORM\Entity(repositoryClass: CreneauRepository::class)]
#[ORM\Index(name: 'idx_creneau_debut', fields: ['debut'])]
#[Assert\Expression('this.getFin() > this.getDebut()', message: 'La fin doit être après le début.')]
#[Assert\Expression('this.getCapacite() >= this.getPlacesPrises()', message: 'La capacité ne peut pas être plus petite que les places déjà réservées.')]
#[CreneauCoherent]
class Creneau
{
    public const STATUT_OUVERT = 'ouvert';
    public const STATUT_FERME = 'ferme';
    public const STATUT_ANNULE = 'annule';

    public const STATUTS = [
        'Ouvert aux réservations' => self::STATUT_OUVERT,
        'Fermé (plus de réservation)' => self::STATUT_FERME,
        'Annulé' => self::STATUT_ANNULE,
    ];

    /** À partir de ce taux de remplissage, le créneau est signalé « presque complet ». */
    public const SEUIL_PRESQUE_COMPLET = 0.8;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'creneaux')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Activite $activite = null;

    #[ORM\Column]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $debut = null;

    #[ORM\Column]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $fin = null;

    /** Nombre total de personnes accueillies (enfants + adultes). */
    #[ORM\Column]
    #[Assert\Positive]
    private int $capacite = 8;

    /** Nombre d'enfants maximum (null = seule la capacité compte). */
    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $enfantsMax = null;

    /** Remplace l'âge minimum de l'activité pour ce créneau (null = celui de l'activité). */
    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $ageMin = null;

    /** Remplace la règle d'accompagnement de l'activité (null = celle de l'activité). */
    #[ORM\Column(nullable: true)]
    private ?bool $accompagnementObligatoire = null;

    /** Après cette date, on ne peut plus réserver (null = jusqu'au début de la séance). */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateLimiteReservation = null;

    /** Annulation gratuite jusqu'à N heures avant le début. */
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $delaiAnnulationHeures = 48;

    /** Nombre de réservations acceptées en liste d'attente (0 = pas de liste d'attente). */
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $listeAttenteMax = 5;

    /** Remplace l'animateur de l'activité pour cette séance. */
    #[ORM\Column(length: 120, nullable: true)]
    private ?string $animateur = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: self::STATUTS)]
    private string $statut = self::STATUT_OUVERT;

    /** @var Collection<int, Reservation> */
    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'creneau')]
    #[ORM\OrderBy(['dateCreation' => \SortDirection::Ascending])]
    private Collection $reservations;

    public function __construct()
    {
        $this->reservations = new ArrayCollection();
    }

    public function __toString(): string
    {
        if (!$this->debut) {
            return 'Nouveau créneau';
        }
        $jours = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];

        return \sprintf('%s · %s %s', $this->activite, $jours[(int) $this->debut->format('w')], $this->debut->format('d/m/Y H\hi'));
    }

    // ---------- Règles calculées ----------

    public function getAgeMinEffectif(): ?int
    {
        return $this->ageMin ?? $this->activite?->getAgeMin();
    }

    public function isAccompagnementObligatoireEffectif(): bool
    {
        return $this->accompagnementObligatoire ?? (bool) $this->activite?->isAccompagnementObligatoire();
    }

    public function getAnimateurEffectif(): ?string
    {
        return $this->animateur ?? $this->activite?->getAnimateur();
    }

    public function getDateLimiteEffective(): \DateTimeImmutable
    {
        return $this->dateLimiteReservation ?? $this->debut;
    }

    /** Dernier moment pour annuler gratuitement. */
    public function getLimiteAnnulationGratuite(): \DateTimeImmutable
    {
        return $this->debut->modify(\sprintf('-%d hours', $this->delaiAnnulationHeures));
    }

    /** @return list<Reservation> les réservations qui occupent des places */
    public function getReservationsOccupantes(): array
    {
        return array_values($this->reservations->filter(static fn (Reservation $r) => $r->occupeDesPlaces())->toArray());
    }

    /** @return list<Reservation> la file d'attente, dans l'ordre d'arrivée */
    public function getListeAttente(): array
    {
        return array_values($this->reservations->filter(static fn (Reservation $r) => Reservation::STATUT_LISTE_ATTENTE === $r->getStatut())->toArray());
    }

    public function getPlacesPrises(): int
    {
        return array_sum(array_map(static fn (Reservation $r) => $r->getNbPlaces(), $this->getReservationsOccupantes()));
    }

    public function getEnfantsInscrits(): int
    {
        return array_sum(array_map(static fn (Reservation $r) => $r->getNbEnfants(), $this->getReservationsOccupantes()));
    }

    public function getPlacesRestantes(): int
    {
        return max(0, $this->capacite - $this->getPlacesPrises());
    }

    /** Places encore ouvertes aux enfants (null = pas de limite propre aux enfants). */
    public function getPlacesEnfantsRestantes(): ?int
    {
        return null === $this->enfantsMax ? null : max(0, $this->enfantsMax - $this->getEnfantsInscrits());
    }

    public function getTauxRemplissage(): float
    {
        return $this->capacite > 0 ? $this->getPlacesPrises() / $this->capacite : 1.0;
    }

    /**
     * Complet = plus aucune place. La limite d'enfants n'entre pas en compte : un atelier
     * pour adultes a « 0 enfant » et reste ouvert aux adultes (ReservationService vérifie les enfants).
     */
    public function isComplet(): bool
    {
        return 0 === $this->getPlacesRestantes();
    }

    public function isPresqueComplet(): bool
    {
        return !$this->isComplet() && $this->getTauxRemplissage() >= self::SEUIL_PRESQUE_COMPLET;
    }

    public function isPasse(): bool
    {
        return $this->debut <= new \DateTimeImmutable();
    }

    /** Peut-on encore réserver (ou s'inscrire en liste d'attente) ? */
    public function isReservable(): bool
    {
        return self::STATUT_OUVERT === $this->statut
            && $this->getDateLimiteEffective() > new \DateTimeImmutable()
            && (bool) $this->activite?->isActif();
    }

    public function isListeAttenteOuverte(): bool
    {
        return $this->isReservable() && \count($this->getListeAttente()) < $this->listeAttenteMax;
    }

    // ---------- Accesseurs ----------

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getActivite(): ?Activite
    {
        return $this->activite;
    }

    public function setActivite(?Activite $activite): static
    {
        $this->activite = $activite;

        return $this;
    }

    public function getDebut(): ?\DateTimeImmutable
    {
        return $this->debut;
    }

    public function setDebut(?\DateTimeImmutable $debut): static
    {
        $this->debut = $debut;

        return $this;
    }

    public function getFin(): ?\DateTimeImmutable
    {
        return $this->fin;
    }

    public function setFin(?\DateTimeImmutable $fin): static
    {
        $this->fin = $fin;

        return $this;
    }

    public function getCapacite(): int
    {
        return $this->capacite;
    }

    public function setCapacite(int $capacite): static
    {
        $this->capacite = $capacite;

        return $this;
    }

    public function getEnfantsMax(): ?int
    {
        return $this->enfantsMax;
    }

    public function setEnfantsMax(?int $enfantsMax): static
    {
        $this->enfantsMax = $enfantsMax;

        return $this;
    }

    public function getAgeMin(): ?int
    {
        return $this->ageMin;
    }

    public function setAgeMin(?int $ageMin): static
    {
        $this->ageMin = $ageMin;

        return $this;
    }

    public function getAccompagnementObligatoire(): ?bool
    {
        return $this->accompagnementObligatoire;
    }

    public function setAccompagnementObligatoire(?bool $accompagnementObligatoire): static
    {
        $this->accompagnementObligatoire = $accompagnementObligatoire;

        return $this;
    }

    public function getDateLimiteReservation(): ?\DateTimeImmutable
    {
        return $this->dateLimiteReservation;
    }

    public function setDateLimiteReservation(?\DateTimeImmutable $dateLimiteReservation): static
    {
        $this->dateLimiteReservation = $dateLimiteReservation;

        return $this;
    }

    public function getDelaiAnnulationHeures(): int
    {
        return $this->delaiAnnulationHeures;
    }

    public function setDelaiAnnulationHeures(int $delaiAnnulationHeures): static
    {
        $this->delaiAnnulationHeures = $delaiAnnulationHeures;

        return $this;
    }

    public function getListeAttenteMax(): int
    {
        return $this->listeAttenteMax;
    }

    public function setListeAttenteMax(int $listeAttenteMax): static
    {
        $this->listeAttenteMax = $listeAttenteMax;

        return $this;
    }

    public function getAnimateur(): ?string
    {
        return $this->animateur;
    }

    public function setAnimateur(?string $animateur): static
    {
        $this->animateur = $animateur;

        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    /** @return Collection<int, Reservation> */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }
}

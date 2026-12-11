<?php

namespace App\Entity;

use App\Repository\ReservationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Une réservation d'un client sur un créneau.
 *
 * Cycle de vie (statut) :
 *   confirmee / sur_place  → places prises (payée en ligne / à régler à l'accueil)
 *   liste_attente          → aucune place prise, rien payé
 *   place_proposee         → une place s'est libérée et lui est gardée 2 h : il confirme et paie, ou elle expire
 *   annulee / expiree      → plus aucune place
 *
 * nbPlaces et nbEnfants sont recopiés à la création : le créneau les additionne
 * pour calculer ses places restantes sans relire chaque ligne.
 */
#[ORM\Entity(repositoryClass: ReservationRepository::class)]
#[ORM\Index(name: 'idx_reservation_statut', fields: ['statut'])]
class Reservation
{
    public const STATUT_CONFIRMEE = 'confirmee';
    public const STATUT_SUR_PLACE = 'sur_place';
    public const STATUT_LISTE_ATTENTE = 'liste_attente';
    public const STATUT_PLACE_PROPOSEE = 'place_proposee';
    public const STATUT_ANNULEE = 'annulee';
    public const STATUT_EXPIREE = 'expiree';

    public const STATUTS = [
        'Confirmée, payée' => self::STATUT_CONFIRMEE,
        'Confirmée, à régler sur place' => self::STATUT_SUR_PLACE,
        "Liste d'attente" => self::STATUT_LISTE_ATTENTE,
        'Place proposée (à confirmer)' => self::STATUT_PLACE_PROPOSEE,
        'Annulée' => self::STATUT_ANNULEE,
        'Expirée' => self::STATUT_EXPIREE,
    ];

    /** Ces statuts occupent des places sur le créneau. */
    public const STATUTS_OCCUPANT = [self::STATUT_CONFIRMEE, self::STATUT_SUR_PLACE, self::STATUT_PLACE_PROPOSEE];

    /** Temps laissé pour confirmer une place libérée depuis la liste d'attente. */
    public const DELAI_PLACE_PROPOSEE = '+2 hours';

    /** Nombre de reports gratuits autorisés après le délai d'annulation. */
    public const REPORTS_MAX = 1;

    public const PAIEMENT_CARTE = 'carte';
    public const PAIEMENT_CARTE_CADEAU = 'carte_cadeau';
    public const PAIEMENT_SUR_PLACE = 'sur_place';

    public const PAIEMENTS = [
        'Carte bancaire (simulée)' => self::PAIEMENT_CARTE,
        'Carte cadeau' => self::PAIEMENT_CARTE_CADEAU,
        'Sur place' => self::PAIEMENT_SUR_PLACE,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Numéro lisible donné au client (RES-2026-0042). */
    #[ORM\Column(length: 30, unique: true)]
    private ?string $numero = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Utilisateur $utilisateur = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Creneau $creneau = null;

    #[ORM\Column(length: 20)]
    private string $statut = self::STATUT_CONFIRMEE;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateCreation = null;

    #[ORM\Column]
    private int $nbPlaces = 0;

    #[ORM\Column]
    private int $nbEnfants = 0;

    /** Montants en centimes : avant réduction, réductions, total payé. */
    #[ORM\Column]
    private int $montantBrut = 0;

    #[ORM\Column]
    private int $montantReduction = 0;

    #[ORM\Column]
    private int $montantTotal = 0;

    /** Code partenaire utilisé (gardé même si la réduction est supprimée ensuite). */
    #[ORM\Column(length: 40, nullable: true)]
    private ?string $codeReduction = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?CarteCadeau $carteCadeau = null;

    /** Partie du total payée avec la carte cadeau (centimes), recréditée en cas d'annulation gratuite. */
    #[ORM\Column]
    private int $montantCarteCadeau = 0;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $modePaiement = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $datePaiement = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $remarques = null;

    #[ORM\Column]
    private int $nbReports = 0;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateAnnulation = null;

    /** Pour une place proposée : date limite pour confirmer. */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $expirationProposition = null;

    /** Remboursement simulé lors d'une annulation gratuite (centimes). */
    #[ORM\Column]
    private int $montantRembourse = 0;

    /** @var Collection<int, LigneReservation> */
    #[ORM\OneToMany(targetEntity: LigneReservation::class, mappedBy: 'reservation', cascade: ['persist'], orphanRemoval: true)]
    private Collection $lignes;

    /** @var Collection<int, Participant> */
    #[ORM\OneToMany(targetEntity: Participant::class, mappedBy: 'reservation', cascade: ['persist'], orphanRemoval: true)]
    private Collection $participants;

    public function __construct()
    {
        $this->lignes = new ArrayCollection();
        $this->participants = new ArrayCollection();
        $this->dateCreation = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return (string) $this->numero;
    }

    public function occupeDesPlaces(): bool
    {
        return \in_array($this->statut, self::STATUTS_OCCUPANT, true);
    }

    public function isConfirmee(): bool
    {
        return \in_array($this->statut, [self::STATUT_CONFIRMEE, self::STATUT_SUR_PLACE], true);
    }

    public function getStatutLibelle(): string
    {
        return (string) array_search($this->statut, self::STATUTS, true);
    }

    /** Annulation gratuite encore possible ? */
    public function isAnnulableGratuitement(?\DateTimeImmutable $le = null): bool
    {
        return $this->isConfirmee() && ($le ?? new \DateTimeImmutable()) < $this->creneau->getLimiteAnnulationGratuite();
    }

    /** Report possible : réservation confirmée, séance pas commencée, report pas encore utilisé. */
    public function isReportable(?\DateTimeImmutable $le = null): bool
    {
        return $this->isConfirmee()
            && ($le ?? new \DateTimeImmutable()) < $this->creneau->getDebut()
            && $this->nbReports < self::REPORTS_MAX;
    }

    /** Position dans la liste d'attente (1 = la prochaine), ou null. */
    public function getPositionAttente(): ?int
    {
        if (self::STATUT_LISTE_ATTENTE !== $this->statut) {
            return null;
        }
        $position = array_search($this, $this->creneau->getListeAttente(), true);

        return false === $position ? null : $position + 1;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumero(): ?string
    {
        return $this->numero;
    }

    public function setNumero(string $numero): static
    {
        $this->numero = $numero;

        return $this;
    }

    public function getUtilisateur(): ?Utilisateur
    {
        return $this->utilisateur;
    }

    public function setUtilisateur(?Utilisateur $utilisateur): static
    {
        $this->utilisateur = $utilisateur;

        return $this;
    }

    public function getCreneau(): ?Creneau
    {
        return $this->creneau;
    }

    public function setCreneau(?Creneau $creneau): static
    {
        $this->creneau = $creneau;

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

    public function getDateCreation(): ?\DateTimeImmutable
    {
        return $this->dateCreation;
    }

    public function setDateCreation(\DateTimeImmutable $dateCreation): static
    {
        $this->dateCreation = $dateCreation;

        return $this;
    }

    public function getNbPlaces(): int
    {
        return $this->nbPlaces;
    }

    public function setNbPlaces(int $nbPlaces): static
    {
        $this->nbPlaces = $nbPlaces;

        return $this;
    }

    public function getNbEnfants(): int
    {
        return $this->nbEnfants;
    }

    public function setNbEnfants(int $nbEnfants): static
    {
        $this->nbEnfants = $nbEnfants;

        return $this;
    }

    public function getMontantBrut(): int
    {
        return $this->montantBrut;
    }

    public function setMontantBrut(int $montantBrut): static
    {
        $this->montantBrut = $montantBrut;

        return $this;
    }

    public function getMontantReduction(): int
    {
        return $this->montantReduction;
    }

    public function setMontantReduction(int $montantReduction): static
    {
        $this->montantReduction = $montantReduction;

        return $this;
    }

    public function getMontantTotal(): int
    {
        return $this->montantTotal;
    }

    public function setMontantTotal(int $montantTotal): static
    {
        $this->montantTotal = $montantTotal;

        return $this;
    }

    public function getCodeReduction(): ?string
    {
        return $this->codeReduction;
    }

    public function setCodeReduction(?string $codeReduction): static
    {
        $this->codeReduction = $codeReduction;

        return $this;
    }

    public function getCarteCadeau(): ?CarteCadeau
    {
        return $this->carteCadeau;
    }

    public function setCarteCadeau(?CarteCadeau $carteCadeau): static
    {
        $this->carteCadeau = $carteCadeau;

        return $this;
    }

    public function getMontantCarteCadeau(): int
    {
        return $this->montantCarteCadeau;
    }

    public function setMontantCarteCadeau(int $montantCarteCadeau): static
    {
        $this->montantCarteCadeau = $montantCarteCadeau;

        return $this;
    }

    /** Ce qui reste à payer par carte ou sur place. */
    public function getResteAPayer(): int
    {
        return $this->montantTotal - $this->montantCarteCadeau;
    }

    public function getModePaiement(): ?string
    {
        return $this->modePaiement;
    }

    public function setModePaiement(?string $modePaiement): static
    {
        $this->modePaiement = $modePaiement;

        return $this;
    }

    public function getDatePaiement(): ?\DateTimeImmutable
    {
        return $this->datePaiement;
    }

    public function setDatePaiement(?\DateTimeImmutable $datePaiement): static
    {
        $this->datePaiement = $datePaiement;

        return $this;
    }

    public function getRemarques(): ?string
    {
        return $this->remarques;
    }

    public function setRemarques(?string $remarques): static
    {
        $this->remarques = $remarques;

        return $this;
    }

    public function getNbReports(): int
    {
        return $this->nbReports;
    }

    public function setNbReports(int $nbReports): static
    {
        $this->nbReports = $nbReports;

        return $this;
    }

    public function getDateAnnulation(): ?\DateTimeImmutable
    {
        return $this->dateAnnulation;
    }

    public function setDateAnnulation(?\DateTimeImmutable $dateAnnulation): static
    {
        $this->dateAnnulation = $dateAnnulation;

        return $this;
    }

    public function getExpirationProposition(): ?\DateTimeImmutable
    {
        return $this->expirationProposition;
    }

    public function setExpirationProposition(?\DateTimeImmutable $expirationProposition): static
    {
        $this->expirationProposition = $expirationProposition;

        return $this;
    }

    public function getMontantRembourse(): int
    {
        return $this->montantRembourse;
    }

    public function setMontantRembourse(int $montantRembourse): static
    {
        $this->montantRembourse = $montantRembourse;

        return $this;
    }

    /** @return Collection<int, LigneReservation> */
    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function addLigne(LigneReservation $ligne): static
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
            $ligne->setReservation($this);
        }

        return $this;
    }

    public function removeLigne(LigneReservation $ligne): static
    {
        $this->lignes->removeElement($ligne);

        return $this;
    }

    /** @return Collection<int, Participant> */
    public function getParticipants(): Collection
    {
        return $this->participants;
    }

    public function addParticipant(Participant $participant): static
    {
        if (!$this->participants->contains($participant)) {
            $this->participants->add($participant);
            $participant->setReservation($this);
        }

        return $this;
    }

    public function removeParticipant(Participant $participant): static
    {
        $this->participants->removeElement($participant);

        return $this;
    }
}

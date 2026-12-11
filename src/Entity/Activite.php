<?php

namespace App\Entity;

use App\Repository\ActiviteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Un atelier proposé par Chou'zy (« Cookies géants », « Petits chefs en duo »…).
 * L'activité décrit ce qu'on fait ; les dates sont dans ses Creneau.
 * Les règles posées ici (âge minimum, accompagnement) valent pour tous ses créneaux,
 * sauf si un créneau les remplace.
 */
#[ORM\Entity(repositoryClass: ActiviteRepository::class)]
#[UniqueEntity(fields: ['slug'])]
class Activite
{
    public const PUBLIC_DUO = 'duo_4_5';
    public const PUBLIC_ENFANT = 'enfant_6_11';
    public const PUBLIC_FAMILLE = 'famille';
    public const PUBLIC_ADULTE = 'adulte';
    public const PUBLIC_CONFORT = 'confort';

    /** Libellé affiché => valeur en base (ordre des filtres du catalogue). */
    public const PUBLICS = [
        'Enfants 4 et 5 ans en duo' => self::PUBLIC_DUO,
        'Enfants 6 à 11 ans' => self::PUBLIC_ENFANT,
        'En famille' => self::PUBLIC_FAMILLE,
        'Adultes' => self::PUBLIC_ADULTE,
        'Mode confort, grands-parents' => self::PUBLIC_CONFORT,
    ];

    public const NIVEAUX = [
        'Découverte' => 'decouverte',
        'Confirmé' => 'confirme',
        'Expert' => 'expert',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    private ?string $titre = null;

    /** Adresse lisible : /ateliers/cookies-geants */
    #[ORM\Column(length: 140, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Regex('/^[a-z0-9-]+$/', message: 'Minuscules, chiffres et tirets seulement.')]
    private ?string $slug = null;

    /** Une phrase pour la carte du catalogue. */
    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    private ?string $accroche = null;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    private ?string $description = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: self::PUBLICS)]
    private string $public = self::PUBLIC_ENFANT;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: self::NIVEAUX)]
    private string $niveau = 'decouverte';

    #[ORM\Column]
    #[Assert\Positive]
    private int $dureeMinutes = 90;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $deroule = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $allergenes = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $animateur = null;

    /** Ce que l'on rapporte à la maison (« 6 cookies, un diplôme et la recette »). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $aEmporter = null;

    /** Âge minimum des enfants participants (null = pas de limite). */
    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $ageMin = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $ageMax = null;

    /** Vrai si chaque réservation doit compter au moins un adulte (atelier duo, famille). */
    #[ORM\Column]
    private bool $accompagnementObligatoire = false;

    /** Réponse à « Faut-il rester ? » sur la fiche. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $infoParents = null;

    #[ORM\Column]
    private bool $bio = true;

    /** Pourcentage de sucre en moins par rapport à la recette classique. */
    #[ORM\Column(nullable: true)]
    #[Assert\Range(min: 0, max: 100)]
    private ?int $sucreEnMoins = null;

    /** Une activité inactive n'apparaît plus sur le site, mais ses réservations restent. */
    #[ORM\Column]
    private bool $actif = true;

    /**
     * Les formules de prix proposées pour cet atelier (enfant, duo, famille…).
     *
     * @var Collection<int, Tarif>
     */
    #[ORM\ManyToMany(targetEntity: Tarif::class, inversedBy: 'activites')]
    #[ORM\OrderBy(['ordre' => \SortDirection::Ascending])]
    private Collection $tarifs;

    /** @var Collection<int, Creneau> */
    #[ORM\OneToMany(targetEntity: Creneau::class, mappedBy: 'activite')]
    #[ORM\OrderBy(['debut' => \SortDirection::Ascending])]
    private Collection $creneaux;

    /** La recette réalisée pendant l'atelier, que l'enfant peut refaire dans sa zone. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Recette $recette = null;

    /** Intervenant invité (soirée avec une diététicienne, un coach…). */
    #[ORM\ManyToOne(inversedBy: 'activites')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Partenaire $partenaire = null;

    public function __construct()
    {
        $this->tarifs = new ArrayCollection();
        $this->creneaux = new ArrayCollection();
    }

    public function __toString(): string
    {
        return (string) $this->titre;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getAccroche(): ?string
    {
        return $this->accroche;
    }

    public function setAccroche(string $accroche): static
    {
        $this->accroche = $accroche;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPublic(): string
    {
        return $this->public;
    }

    public function setPublic(string $public): static
    {
        $this->public = $public;

        return $this;
    }

    public function getPublicLibelle(): string
    {
        return (string) array_search($this->public, self::PUBLICS, true);
    }

    public function getNiveau(): string
    {
        return $this->niveau;
    }

    public function setNiveau(string $niveau): static
    {
        $this->niveau = $niveau;

        return $this;
    }

    public function getNiveauLibelle(): string
    {
        return (string) array_search($this->niveau, self::NIVEAUX, true);
    }

    public function getDureeMinutes(): int
    {
        return $this->dureeMinutes;
    }

    public function setDureeMinutes(int $dureeMinutes): static
    {
        $this->dureeMinutes = $dureeMinutes;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function getDeroule(): ?string
    {
        return $this->deroule;
    }

    public function setDeroule(?string $deroule): static
    {
        $this->deroule = $deroule;

        return $this;
    }

    public function getAllergenes(): ?string
    {
        return $this->allergenes;
    }

    public function setAllergenes(?string $allergenes): static
    {
        $this->allergenes = $allergenes;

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

    public function getAEmporter(): ?string
    {
        return $this->aEmporter;
    }

    public function setAEmporter(?string $aEmporter): static
    {
        $this->aEmporter = $aEmporter;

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

    public function getAgeMax(): ?int
    {
        return $this->ageMax;
    }

    public function setAgeMax(?int $ageMax): static
    {
        $this->ageMax = $ageMax;

        return $this;
    }

    public function isAccompagnementObligatoire(): bool
    {
        return $this->accompagnementObligatoire;
    }

    public function setAccompagnementObligatoire(bool $accompagnementObligatoire): static
    {
        $this->accompagnementObligatoire = $accompagnementObligatoire;

        return $this;
    }

    public function getInfoParents(): ?string
    {
        return $this->infoParents;
    }

    public function setInfoParents(?string $infoParents): static
    {
        $this->infoParents = $infoParents;

        return $this;
    }

    public function isBio(): bool
    {
        return $this->bio;
    }

    public function setBio(bool $bio): static
    {
        $this->bio = $bio;

        return $this;
    }

    public function getSucreEnMoins(): ?int
    {
        return $this->sucreEnMoins;
    }

    public function setSucreEnMoins(?int $sucreEnMoins): static
    {
        $this->sucreEnMoins = $sucreEnMoins;

        return $this;
    }

    public function isActif(): bool
    {
        return $this->actif;
    }

    public function setActif(bool $actif): static
    {
        $this->actif = $actif;

        return $this;
    }

    /** @return Collection<int, Tarif> */
    public function getTarifs(): Collection
    {
        return $this->tarifs;
    }

    /** @return list<Tarif> seulement les formules actives */
    public function getTarifsActifs(): array
    {
        return array_values($this->tarifs->filter(static fn (Tarif $t) => $t->isActif())->toArray());
    }

    /** Prix le plus bas, pour « à partir de … » sur les cartes. */
    public function getPrixMin(): ?int
    {
        $prix = array_map(static fn (Tarif $t) => $t->getPrix(), $this->getTarifsActifs());

        return $prix ? min($prix) : null;
    }

    public function addTarif(Tarif $tarif): static
    {
        if (!$this->tarifs->contains($tarif)) {
            $this->tarifs->add($tarif);
        }

        return $this;
    }

    public function removeTarif(Tarif $tarif): static
    {
        $this->tarifs->removeElement($tarif);

        return $this;
    }

    /** @return Collection<int, Creneau> */
    public function getCreneaux(): Collection
    {
        return $this->creneaux;
    }

    /** @return list<Creneau> créneaux ouverts et pas encore passés */
    public function getCreneauxAVenir(): array
    {
        $maintenant = new \DateTimeImmutable();

        return array_values($this->creneaux->filter(
            static fn (Creneau $c) => $c->getDebut() > $maintenant && Creneau::STATUT_OUVERT === $c->getStatut()
        )->toArray());
    }

    public function getRecette(): ?Recette
    {
        return $this->recette;
    }

    public function setRecette(?Recette $recette): static
    {
        $this->recette = $recette;

        return $this;
    }

    public function getPartenaire(): ?Partenaire
    {
        return $this->partenaire;
    }

    public function setPartenaire(?Partenaire $partenaire): static
    {
        $this->partenaire = $partenaire;

        return $this;
    }
}

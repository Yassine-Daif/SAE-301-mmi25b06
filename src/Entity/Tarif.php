<?php

namespace App\Entity;

use App\Repository\TarifRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Une formule de prix, avec son critère écrit en clair pour le client.
 * Exemples : « Enfant 6-11 ans » (1 place, 1 enfant), « Duo parent + enfant 4-5 ans »
 * (2 places : 1 enfant et 1 adulte), « Famille » (4 places : 2 enfants et 2 adultes).
 *
 * Réserver N fois une formule prend N × nbPlaces places sur le créneau :
 * c'est ainsi que le nombre de personnes agit à la fois sur les places et sur le prix.
 * Les prix sont réglés à un seul endroit et se mettent à jour partout.
 */
#[ORM\Entity(repositoryClass: TarifRepository::class)]
#[UniqueEntity(fields: ['code'])]
#[Assert\Expression('this.getNbEnfants() + this.getNbAdultes() == this.getNbPlaces()', message: 'Le nombre de places doit être égal à enfants + adultes.')]
class Tarif
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    private ?string $libelle = null;

    /** Identifiant technique stable (enfant, adulte, duo, famille…). */
    #[ORM\Column(length: 40, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Regex('/^[a-z0-9_]+$/')]
    private ?string $code = null;

    /** Phrase affichée au client : à qui s'adresse ce prix. */
    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    private ?string $critere = null;

    /** Prix en centimes (4800 = 48,00 €) : un entier évite les erreurs d'arrondi des nombres à virgule. */
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $prix = 0;

    #[ORM\Column]
    #[Assert\Positive]
    private int $nbPlaces = 1;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $nbEnfants = 1;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $nbAdultes = 0;

    /** Ordre d'affichage dans les listes de prix. */
    #[ORM\Column]
    private int $ordre = 0;

    #[ORM\Column]
    private bool $actif = true;

    /** @var Collection<int, Activite> */
    #[ORM\ManyToMany(targetEntity: Activite::class, mappedBy: 'tarifs')]
    private Collection $activites;

    public function __construct()
    {
        $this->activites = new ArrayCollection();
    }

    public function __toString(): string
    {
        return \sprintf('%s · %s €', $this->libelle, number_format($this->prix / 100, 2, ',', ' '));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(string $libelle): static
    {
        $this->libelle = $libelle;

        return $this;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function getCritere(): ?string
    {
        return $this->critere;
    }

    public function setCritere(string $critere): static
    {
        $this->critere = $critere;

        return $this;
    }

    public function getPrix(): int
    {
        return $this->prix;
    }

    public function setPrix(int $prix): static
    {
        $this->prix = $prix;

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

    public function getNbAdultes(): int
    {
        return $this->nbAdultes;
    }

    public function setNbAdultes(int $nbAdultes): static
    {
        $this->nbAdultes = $nbAdultes;

        return $this;
    }

    public function getOrdre(): int
    {
        return $this->ordre;
    }

    public function setOrdre(int $ordre): static
    {
        $this->ordre = $ordre;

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

    /** @return Collection<int, Activite> */
    public function getActivites(): Collection
    {
        return $this->activites;
    }
}

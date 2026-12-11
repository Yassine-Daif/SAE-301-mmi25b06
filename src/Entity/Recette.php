<?php

namespace App\Entity;

use App\Repository\RecetteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Une recette, partagée par les deux zones : la fiche recette des grands
 * et la recette pas à pas des enfants utilisent la même ligne en base.
 */
#[ORM\Entity(repositoryClass: RecetteRepository::class)]
#[UniqueEntity(fields: ['slug'])]
class Recette
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    private ?string $titre = null;

    #[ORM\Column(length: 140, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Regex('/^[a-z0-9-]+$/')]
    private ?string $slug = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    private ?string $resume = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column]
    #[Assert\Positive]
    private int $dureeMinutes = 30;

    /** 1 = facile, 2 = moyen, 3 = difficile. */
    #[ORM\Column]
    #[Assert\Range(min: 1, max: 3)]
    private int $difficulte = 1;

    #[ORM\Column]
    #[Assert\Positive]
    private int $portions = 6;

    /** Un ingrédient par ligne (« 2 bananes bien mûres »). */
    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    private ?string $ingredients = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Range(min: 0, max: 100)]
    private ?int $sucreEnMoins = null;

    /** « Le secret du chef » : pourquoi la recette est plus saine. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $secretDuChef = null;

    #[ORM\Column]
    private bool $visibleEnfants = true;

    #[ORM\Column]
    private bool $visibleGrands = true;

    /** @var Collection<int, EtapeRecette> */
    #[ORM\OneToMany(targetEntity: EtapeRecette::class, mappedBy: 'recette', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['ordre' => \SortDirection::Ascending])]
    #[Assert\Valid]
    private Collection $etapes;

    /** Badge gagné par l'enfant quand il termine la recette. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Badge $badge = null;

    public function __construct()
    {
        $this->etapes = new ArrayCollection();
    }

    public function __toString(): string
    {
        return (string) $this->titre;
    }

    /** @return list<string> */
    public function getListeIngredients(): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) $this->ingredients))));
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

    public function getResume(): ?string
    {
        return $this->resume;
    }

    public function setResume(string $resume): static
    {
        $this->resume = $resume;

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

    public function getDureeMinutes(): int
    {
        return $this->dureeMinutes;
    }

    public function setDureeMinutes(int $dureeMinutes): static
    {
        $this->dureeMinutes = $dureeMinutes;

        return $this;
    }

    public function getDifficulte(): int
    {
        return $this->difficulte;
    }

    public function setDifficulte(int $difficulte): static
    {
        $this->difficulte = $difficulte;

        return $this;
    }

    public function getPortions(): int
    {
        return $this->portions;
    }

    public function setPortions(int $portions): static
    {
        $this->portions = $portions;

        return $this;
    }

    public function getIngredients(): ?string
    {
        return $this->ingredients;
    }

    public function setIngredients(string $ingredients): static
    {
        $this->ingredients = $ingredients;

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

    public function getSecretDuChef(): ?string
    {
        return $this->secretDuChef;
    }

    public function setSecretDuChef(?string $secretDuChef): static
    {
        $this->secretDuChef = $secretDuChef;

        return $this;
    }

    public function isVisibleEnfants(): bool
    {
        return $this->visibleEnfants;
    }

    public function setVisibleEnfants(bool $visibleEnfants): static
    {
        $this->visibleEnfants = $visibleEnfants;

        return $this;
    }

    public function isVisibleGrands(): bool
    {
        return $this->visibleGrands;
    }

    public function setVisibleGrands(bool $visibleGrands): static
    {
        $this->visibleGrands = $visibleGrands;

        return $this;
    }

    /** @return Collection<int, EtapeRecette> */
    public function getEtapes(): Collection
    {
        return $this->etapes;
    }

    public function addEtape(EtapeRecette $etape): static
    {
        if (!$this->etapes->contains($etape)) {
            $this->etapes->add($etape);
            $etape->setRecette($this);
        }

        return $this;
    }

    public function removeEtape(EtapeRecette $etape): static
    {
        $this->etapes->removeElement($etape);

        return $this;
    }

    public function getBadge(): ?Badge
    {
        return $this->badge;
    }

    public function setBadge(?Badge $badge): static
    {
        $this->badge = $badge;

        return $this;
    }
}

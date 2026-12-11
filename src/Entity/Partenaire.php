<?php

namespace App\Entity;

use App\Repository\PartenaireRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Partenaire de Chou'zy (diététicienne, coach…) : anime des soirées et a son code de réduction. */
#[ORM\Entity(repositoryClass: PartenaireRepository::class)]
class Partenaire
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    private ?string $nom = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    private ?string $metier = null;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url(requireTld: true)]
    private ?string $lien = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column]
    private bool $visible = true;

    /** @var Collection<int, Activite> */
    #[ORM\OneToMany(targetEntity: Activite::class, mappedBy: 'partenaire')]
    private Collection $activites;

    /** @var Collection<int, Reduction> */
    #[ORM\OneToMany(targetEntity: Reduction::class, mappedBy: 'partenaire')]
    private Collection $reductions;

    public function __construct()
    {
        $this->activites = new ArrayCollection();
        $this->reductions = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->nom.', '.$this->metier;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getMetier(): ?string
    {
        return $this->metier;
    }

    public function setMetier(string $metier): static
    {
        $this->metier = $metier;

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

    public function getLien(): ?string
    {
        return $this->lien;
    }

    public function setLien(?string $lien): static
    {
        $this->lien = $lien;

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

    public function isVisible(): bool
    {
        return $this->visible;
    }

    public function setVisible(bool $visible): static
    {
        $this->visible = $visible;

        return $this;
    }

    /** @return Collection<int, Activite> */
    public function getActivites(): Collection
    {
        return $this->activites;
    }

    /** @return Collection<int, Reduction> */
    public function getReductions(): Collection
    {
        return $this->reductions;
    }
}

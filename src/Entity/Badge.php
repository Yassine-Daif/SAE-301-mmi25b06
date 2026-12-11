<?php

namespace App\Entity;

use App\Repository\BadgeRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Un badge de la collection des enfants. Gagné :
 *  - en terminant une recette (Recette::badge),
 *  - en réussissant un défi (Defi::badge),
 *  - en atteignant un nombre de recettes terminées (seuilRecettes),
 *  - ou en vrai à l'atelier (type atelier, attribué par le gérant).
 */
#[ORM\Entity(repositoryClass: BadgeRepository::class)]
class Badge
{
    public const TYPES = [
        'Recette terminée' => 'recette',
        'Défi réussi' => 'defi',
        'Nombre de recettes' => 'progression',
        "Gagné à l'atelier" => 'atelier',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    private ?string $nom = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    private ?string $description = null;

    /** Indice montré sur le badge grisé pas encore gagné. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $indice = null;

    /** Emoji affiché tant que la DA n'a pas fourni les illustrations. */
    #[ORM\Column(length: 16)]
    #[Assert\NotBlank]
    private string $icone = '⭐';

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: self::TYPES)]
    private string $type = 'recette';

    /** Pour le type progression : nombre de recettes terminées à atteindre. */
    #[ORM\Column(nullable: true)]
    #[Assert\Positive]
    private ?int $seuilRecettes = null;

    #[ORM\Column]
    private int $ordre = 0;

    public function __toString(): string
    {
        return $this->icone.' '.$this->nom;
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getIndice(): ?string
    {
        return $this->indice;
    }

    public function setIndice(?string $indice): static
    {
        $this->indice = $indice;

        return $this;
    }

    public function getIcone(): string
    {
        return $this->icone;
    }

    public function setIcone(string $icone): static
    {
        $this->icone = $icone;

        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getSeuilRecettes(): ?int
    {
        return $this->seuilRecettes;
    }

    public function setSeuilRecettes(?int $seuilRecettes): static
    {
        $this->seuilRecettes = $seuilRecettes;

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
}

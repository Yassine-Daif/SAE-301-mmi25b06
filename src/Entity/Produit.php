<?php

namespace App\Entity;

use App\Repository\ProduitRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/** Un article de la boutique (carnet, tasse, tablier…), montré par les vues de ses mockups. */
#[ORM\Entity(repositoryClass: ProduitRepository::class)]
#[UniqueEntity(fields: ['slug'])]
class Produit
{
    /** En dessous de ce stock, le tableau de bord du gérant affiche une alerte. */
    public const SEUIL_STOCK_BAS = 3;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    private ?string $nom = null;

    #[ORM\Column(length: 140, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Regex('/^[a-z0-9-]+$/')]
    private ?string $slug = null;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    private ?string $description = null;

    /** Prix en centimes. */
    #[ORM\Column]
    #[Assert\Positive]
    private int $prix = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $stock = 0;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    /**
     * Vues du mockup, dans l'ordre d'affichage : noms de fichiers de assets/images/produits/.
     * Une image envoyée dans le back-office passe avant elles.
     *
     * @var list<string>
     */
    #[ORM\Column(type: 'json')]
    private array $galerie = [];

    #[ORM\ManyToOne(inversedBy: 'produits')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Categorie $categorie = null;

    #[ORM\Column]
    private bool $actif = true;

    /** Mis en avant sur la page d'accueil de la boutique. */
    #[ORM\Column]
    private bool $enAvant = false;

    public function __toString(): string
    {
        return (string) $this->nom;
    }

    public function isEnStock(): bool
    {
        return $this->stock > 0;
    }

    public function isStockBas(): bool
    {
        return $this->stock <= self::SEUIL_STOCK_BAS;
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

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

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

    public function getPrix(): int
    {
        return $this->prix;
    }

    public function setPrix(int $prix): static
    {
        $this->prix = $prix;

        return $this;
    }

    public function getStock(): int
    {
        return $this->stock;
    }

    public function setStock(int $stock): static
    {
        $this->stock = $stock;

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

    /** @return list<string> */
    public function getGalerie(): array
    {
        return $this->galerie;
    }

    /** @param list<string> $galerie */
    public function setGalerie(array $galerie): static
    {
        $this->galerie = array_values($galerie);

        return $this;
    }

    public function getCategorie(): ?Categorie
    {
        return $this->categorie;
    }

    public function setCategorie(?Categorie $categorie): static
    {
        $this->categorie = $categorie;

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

    public function isEnAvant(): bool
    {
        return $this->enAvant;
    }

    public function setEnAvant(bool $enAvant): static
    {
        $this->enAvant = $enAvant;

        return $this;
    }
}

<?php

namespace App\Entity;

use App\Repository\EtapeRecetteRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Une étape de recette pour la zone enfants. Deux textes :
 *  - texte    : mode apprenti (6-11 ans), l'enfant lit seul ;
 *  - texteDuo : mode duo (4-5 ans), phrase très courte lue à voix haute avec le parent.
 */
#[ORM\Entity(repositoryClass: EtapeRecetteRepository::class)]
class EtapeRecette
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'etapes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Recette $recette = null;

    #[ORM\Column]
    #[Assert\Positive]
    private int $ordre = 1;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    private ?string $texte = null;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $texteDuo = null;

    /** Ce qu'il faut pour cette étape, un élément par ligne. */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $ingredients = null;

    /** Minuteur intégré à l'étape, en secondes (null = pas de minuteur). */
    #[ORM\Column(nullable: true)]
    #[Assert\Positive]
    private ?int $minuteurSecondes = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $astuce = null;

    /** Image ou courte vidéo qui montre le geste. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $media = null;

    /** L'enfant a besoin d'un adulte (four, couteau). */
    #[ORM\Column]
    private bool $aideAdulte = false;

    public function __toString(): string
    {
        return 'Étape '.$this->ordre.' · '.$this->texte;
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

    public function getRecette(): ?Recette
    {
        return $this->recette;
    }

    public function setRecette(?Recette $recette): static
    {
        $this->recette = $recette;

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

    public function getTexte(): ?string
    {
        return $this->texte;
    }

    public function setTexte(string $texte): static
    {
        $this->texte = $texte;

        return $this;
    }

    public function getTexteDuo(): ?string
    {
        return $this->texteDuo;
    }

    public function setTexteDuo(?string $texteDuo): static
    {
        $this->texteDuo = $texteDuo;

        return $this;
    }

    public function getIngredients(): ?string
    {
        return $this->ingredients;
    }

    public function setIngredients(?string $ingredients): static
    {
        $this->ingredients = $ingredients;

        return $this;
    }

    public function getMinuteurSecondes(): ?int
    {
        return $this->minuteurSecondes;
    }

    public function setMinuteurSecondes(?int $minuteurSecondes): static
    {
        $this->minuteurSecondes = $minuteurSecondes;

        return $this;
    }

    public function getAstuce(): ?string
    {
        return $this->astuce;
    }

    public function setAstuce(?string $astuce): static
    {
        $this->astuce = $astuce;

        return $this;
    }

    public function getMedia(): ?string
    {
        return $this->media;
    }

    public function setMedia(?string $media): static
    {
        $this->media = $media;

        return $this;
    }

    public function isAideAdulte(): bool
    {
        return $this->aideAdulte;
    }

    public function setAideAdulte(bool $aideAdulte): static
    {
        $this->aideAdulte = $aideAdulte;

        return $this;
    }
}

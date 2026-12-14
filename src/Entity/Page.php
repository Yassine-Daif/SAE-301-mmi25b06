<?php

namespace App\Entity;

use App\Repository\PageRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Page faite avec le constructeur : une liste ordonnée de blocs de la bibliothèque.
 * Chaque bloc est rangé ainsi : ['code' => 'bloc-a-heros', 'reglages' => ['titre' => '…', …]].
 */
#[ORM\Entity(repositoryClass: PageRepository::class)]
#[UniqueEntity(fields: ['slug'])]
class Page
{
    public const UNIVERS = ['Adultes' => 'adultes', 'Enfants' => 'enfants'];

    /** Pages du site qu'une page construite peut refaire : route => nom. L'aperçu montre la page actuelle tant qu'il n'y a pas de bloc. */
    public const PAGES_DU_SITE = [
        'app_accueil' => 'Accueil',
        'app_entre_grands' => 'Espace adultes',
        'app_enfants' => 'Accueil enfants',
        'app_ateliers' => 'Ateliers',
        'app_creneaux' => 'Calendrier',
        'app_offres' => 'Offres et tarifs',
        'app_recettes' => 'Recettes',
        'app_boutique' => 'Boutique',
        'app_offrir' => 'Offrir',
        'app_partenaires' => 'Partenaires',
        'app_qui_sommes_nous' => 'Qui sommes-nous',
        'app_contact' => 'Contact',
        'app_accessibilite' => 'Accessibilité',
        'app_mentions_legales' => 'Mentions légales',
        'app_confidentialite' => 'Confidentialité',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    private ?string $titre = null;

    #[ORM\Column(length: 120, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Regex('/^[a-z0-9]+(-[a-z0-9]+)*$/', message: 'Lettres minuscules, chiffres et tirets seulement.')]
    private ?string $slug = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: self::UNIVERS)]
    private string $univers = 'adultes';

    /** @var list<array{code: string, reglages: array<string, mixed>}> */
    #[ORM\Column(type: Types::JSON)]
    private array $blocs = [];

    #[ORM\Column]
    private bool $publiee = false;

    #[ORM\Column(length: 60, nullable: true)]
    #[Assert\Choice(callback: [self::class, 'routesDuSite'])]
    private ?string $refait = null;

    #[ORM\Column]
    private \DateTimeImmutable $modifieeLe;

    public function __construct()
    {
        $this->modifieeLe = new \DateTimeImmutable();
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

    public function getUnivers(): string
    {
        return $this->univers;
    }

    public function setUnivers(string $univers): static
    {
        $this->univers = $univers;

        return $this;
    }

    /** @return list<array{code: string, reglages: array<string, mixed>}> */
    public function getBlocs(): array
    {
        return $this->blocs;
    }

    /** @param list<array{code: string, reglages: array<string, mixed>}> $blocs */
    public function setBlocs(array $blocs): static
    {
        $this->blocs = $blocs;
        $this->modifieeLe = new \DateTimeImmutable();

        return $this;
    }

    public function isPubliee(): bool
    {
        return $this->publiee;
    }

    public function setPubliee(bool $publiee): static
    {
        $this->publiee = $publiee;

        return $this;
    }

    /** Route de la page du site que cette page refait, ou null. */
    public function getRefait(): ?string
    {
        return $this->refait;
    }

    public function setRefait(?string $refait): static
    {
        $this->refait = $refait ?: null;

        return $this;
    }

    /** @return list<string> */
    public static function routesDuSite(): array
    {
        return array_keys(self::PAGES_DU_SITE);
    }

    public function getModifieeLe(): \DateTimeImmutable
    {
        return $this->modifieeLe;
    }

    public function __toString(): string
    {
        return (string) $this->titre;
    }

    /** « site-… » est l'adresse que prend une page du site refaite (ConstructeurController::site). */
    #[Assert\Callback]
    public function verifierAdresse(ExecutionContextInterface $contexte): void
    {
        if (null === $this->refait && str_starts_with($this->slug, 'site-')) {
            $contexte->buildViolation('Les adresses qui commencent par « site- » sont réservées aux pages du site.')->atPath('slug')->addViolation();
        }
    }
}

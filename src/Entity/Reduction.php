<?php

namespace App\Entity;

use App\Repository\ReductionRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Une réduction, de deux sortes :
 *  - REGLE_FRATRIE : appliquée toute seule, sur chaque enfant au-delà du premier d'une même réservation ;
 *  - REGLE_CODE    : un code saisi par le client (code partenaire « COACHJULIE »), avec date de fin
 *                    et nombre d'utilisations maximum.
 * La valeur est un pourcentage ou un montant fixe en centimes.
 */
#[ORM\Entity(repositoryClass: ReductionRepository::class)]
#[UniqueEntity(fields: ['code'])]
#[Assert\Expression(
    "this.getRegle() != 'code' or this.getCode() != null",
    message: 'Une réduction par code doit avoir un code.'
)]
class Reduction
{
    public const REGLE_CODE = 'code';
    public const REGLE_FRATRIE = 'fratrie';

    public const REGLES = [
        'Code saisi par le client' => self::REGLE_CODE,
        'Automatique : 2e enfant et suivants' => self::REGLE_FRATRIE,
    ];

    public const MODE_POURCENTAGE = 'pourcentage';
    public const MODE_MONTANT = 'montant';

    public const MODES = [
        'Pourcentage' => self::MODE_POURCENTAGE,
        'Montant fixe (centimes)' => self::MODE_MONTANT,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    private ?string $libelle = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: self::REGLES)]
    private string $regle = self::REGLE_CODE;

    /** Code en majuscules, sans espace (null pour une règle automatique). */
    #[ORM\Column(length: 40, unique: true, nullable: true)]
    #[Assert\Regex('/^[A-Z0-9-]+$/', message: 'Majuscules, chiffres et tirets seulement.')]
    private ?string $code = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: self::MODES)]
    private string $mode = self::MODE_POURCENTAGE;

    /** 10 = 10 % en mode pourcentage, ou 500 = 5,00 € en mode montant. */
    #[ORM\Column]
    #[Assert\Positive]
    private int $valeur = 10;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateFin = null;

    /** Nombre d'utilisations maximum (null = illimité). */
    #[ORM\Column(nullable: true)]
    #[Assert\Positive]
    private ?int $utilisationsMax = null;

    #[ORM\Column]
    private int $utilisations = 0;

    #[ORM\Column]
    private bool $actif = true;

    #[ORM\ManyToOne(inversedBy: 'reductions')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Partenaire $partenaire = null;

    public function __toString(): string
    {
        return $this->code ? $this->code.' · '.$this->libelle : (string) $this->libelle;
    }

    /** Une réduction est utilisable si elle est active, pas expirée et pas épuisée. */
    public function isUtilisable(?\DateTimeImmutable $le = null): bool
    {
        $le ??= new \DateTimeImmutable();

        return $this->actif
            && (null === $this->dateFin || $this->dateFin >= $le)
            && (null === $this->utilisationsMax || $this->utilisations < $this->utilisationsMax);
    }

    /** Montant de la réduction (en centimes) pour un montant donné. */
    public function calculer(int $montant): int
    {
        $remise = self::MODE_POURCENTAGE === $this->mode
            ? (int) round($montant * $this->valeur / 100)
            : $this->valeur;

        return min($remise, $montant);
    }

    public function getValeurLibelle(): string
    {
        return self::MODE_POURCENTAGE === $this->mode
            ? '−'.$this->valeur.' %'
            : '−'.number_format($this->valeur / 100, 2, ',', ' ').' €';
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

    public function getRegle(): string
    {
        return $this->regle;
    }

    public function setRegle(string $regle): static
    {
        $this->regle = $regle;

        return $this;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(?string $code): static
    {
        $this->code = null === $code || '' === trim($code) ? null : mb_strtoupper(trim($code));

        return $this;
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function setMode(string $mode): static
    {
        $this->mode = $mode;

        return $this;
    }

    public function getValeur(): int
    {
        return $this->valeur;
    }

    public function setValeur(int $valeur): static
    {
        $this->valeur = $valeur;

        return $this;
    }

    public function getDateFin(): ?\DateTimeImmutable
    {
        return $this->dateFin;
    }

    public function setDateFin(?\DateTimeImmutable $dateFin): static
    {
        $this->dateFin = $dateFin;

        return $this;
    }

    public function getUtilisationsMax(): ?int
    {
        return $this->utilisationsMax;
    }

    public function setUtilisationsMax(?int $utilisationsMax): static
    {
        $this->utilisationsMax = $utilisationsMax;

        return $this;
    }

    public function getUtilisations(): int
    {
        return $this->utilisations;
    }

    public function setUtilisations(int $utilisations): static
    {
        $this->utilisations = $utilisations;

        return $this;
    }

    public function incrementerUtilisations(): static
    {
        ++$this->utilisations;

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

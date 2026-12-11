<?php

namespace App\Entity;

use App\Repository\ProfilRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Un membre de la famille (écran « Qui cuisine aujourd'hui ? »).
 * La date de naissance ouvre le bon espace sans rien demander :
 * 4-5 ans → mode duo (lu avec le parent), 6-11 ans → mode apprenti.
 * Elle sert aussi à vérifier l'âge minimum d'un créneau lors d'une réservation.
 */
#[ORM\Entity(repositoryClass: ProfilRepository::class)]
class Profil
{
    public const TYPE_ENFANT = 'enfant';
    public const TYPE_ADULTE = 'adulte';
    public const TYPE_CONFORT = 'confort';

    public const TYPES = [
        'Enfant' => self::TYPE_ENFANT,
        'Adulte' => self::TYPE_ADULTE,
        'Adulte en mode confort' => self::TYPE_CONFORT,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 60)]
    #[Assert\NotBlank]
    private ?string $prenom = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: self::TYPES)]
    private string $type = self::TYPE_ENFANT;

    /** Obligatoire pour un enfant (calcul de l'âge), facultative pour un adulte. */
    #[ORM\Column(nullable: true)]
    #[Assert\LessThan('today')]
    private ?\DateTimeImmutable $dateNaissance = null;

    /** Petit dessin choisi par l'enfant (emoji), affiché sur sa carte de profil. */
    #[ORM\Column(length: 16, nullable: true)]
    private ?string $avatar = null;

    #[ORM\ManyToOne(inversedBy: 'profils')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Utilisateur $utilisateur = null;

    /** @var Collection<int, BadgeObtenu> */
    #[ORM\OneToMany(targetEntity: BadgeObtenu::class, mappedBy: 'profil', orphanRemoval: true)]
    private Collection $badgesObtenus;

    /** @var Collection<int, RecetteTerminee> */
    #[ORM\OneToMany(targetEntity: RecetteTerminee::class, mappedBy: 'profil', orphanRemoval: true)]
    private Collection $recettesTerminees;

    public function __construct()
    {
        $this->badgesObtenus = new ArrayCollection();
        $this->recettesTerminees = new ArrayCollection();
    }

    public function __toString(): string
    {
        $age = $this->getAge();

        return $this->prenom.(null !== $age && $this->isEnfant() ? ' ('.$age.' ans)' : '');
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;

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

    public function isEnfant(): bool
    {
        return self::TYPE_ENFANT === $this->type;
    }

    public function getDateNaissance(): ?\DateTimeImmutable
    {
        return $this->dateNaissance;
    }

    public function setDateNaissance(?\DateTimeImmutable $dateNaissance): static
    {
        $this->dateNaissance = $dateNaissance;

        return $this;
    }

    /** Âge en années à une date donnée (par défaut aujourd'hui), ou null si la date de naissance manque. */
    public function getAge(?\DateTimeInterface $le = null): ?int
    {
        return $this->dateNaissance?->diff($le ?? new \DateTimeImmutable())->y;
    }

    /** « duo » pour les 4-5 ans, « apprenti » à partir de 6 ans. */
    public function getModeEnfant(): string
    {
        return ($this->getAge() ?? 6) <= 5 ? 'duo' : 'apprenti';
    }

    public function getAvatar(): ?string
    {
        return $this->avatar;
    }

    public function setAvatar(?string $avatar): static
    {
        $this->avatar = $avatar;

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

    /** @return Collection<int, BadgeObtenu> */
    public function getBadgesObtenus(): Collection
    {
        return $this->badgesObtenus;
    }

    public function addBadgeObtenu(BadgeObtenu $badgeObtenu): static
    {
        if (!$this->badgesObtenus->contains($badgeObtenu)) {
            $this->badgesObtenus->add($badgeObtenu);
            $badgeObtenu->setProfil($this);
        }

        return $this;
    }

    public function addRecetteTerminee(RecetteTerminee $recetteTerminee): static
    {
        if (!$this->recettesTerminees->contains($recetteTerminee)) {
            $this->recettesTerminees->add($recetteTerminee);
            $recetteTerminee->setProfil($this);
        }

        return $this;
    }

    public function aLeBadge(Badge $badge): bool
    {
        return $this->badgesObtenus->exists(static fn ($i, BadgeObtenu $b) => $b->getBadge() === $badge);
    }

    /** @return Collection<int, RecetteTerminee> */
    public function getRecettesTerminees(): Collection
    {
        return $this->recettesTerminees;
    }
}

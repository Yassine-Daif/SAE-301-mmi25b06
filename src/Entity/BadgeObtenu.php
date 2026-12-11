<?php

namespace App\Entity;

use App\Repository\BadgeObtenuRepository;
use Doctrine\ORM\Mapping as ORM;

/** Table de liaison Profil ↔ Badge, avec la date (un badge n'est gagné qu'une fois par enfant). */
#[ORM\Entity(repositoryClass: BadgeObtenuRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_profil_badge', fields: ['profil', 'badge'])]
class BadgeObtenu
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'badgesObtenus')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Profil $profil = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Badge $badge = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateObtention = null;

    public function __construct()
    {
        $this->dateObtention = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return $this->badge.' · '.$this->profil?->getPrenom();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProfil(): ?Profil
    {
        return $this->profil;
    }

    public function setProfil(?Profil $profil): static
    {
        $this->profil = $profil;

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

    public function getDateObtention(): ?\DateTimeImmutable
    {
        return $this->dateObtention;
    }

    public function setDateObtention(\DateTimeImmutable $dateObtention): static
    {
        $this->dateObtention = $dateObtention;

        return $this;
    }
}

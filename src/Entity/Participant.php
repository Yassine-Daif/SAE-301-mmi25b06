<?php

namespace App\Entity;

use App\Repository\ParticipantRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Une personne qui vient à l'atelier, dans une réservation.
 * Le prénom et l'âge sont recopiés depuis le profil de la famille (ou saisis),
 * pour la liste d'appel du gérant et pour vérifier l'âge minimum.
 */
#[ORM\Entity(repositoryClass: ParticipantRepository::class)]
class Participant
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'participants')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Reservation $reservation = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Profil $profil = null;

    #[ORM\Column(length: 60)]
    private ?string $prenom = null;

    #[ORM\Column]
    private bool $enfant = true;

    /** Âge le jour de l'atelier (null pour un adulte). */
    #[ORM\Column(nullable: true)]
    private ?int $age = null;

    /** Coché par le gérant pendant l'appel du jour. */
    #[ORM\Column]
    private bool $present = false;

    public function __toString(): string
    {
        return $this->prenom.($this->enfant && null !== $this->age ? ' ('.$this->age.' ans)' : ' (adulte)');
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReservation(): ?Reservation
    {
        return $this->reservation;
    }

    public function setReservation(?Reservation $reservation): static
    {
        $this->reservation = $reservation;

        return $this;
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

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;

        return $this;
    }

    public function isEnfant(): bool
    {
        return $this->enfant;
    }

    public function setEnfant(bool $enfant): static
    {
        $this->enfant = $enfant;

        return $this;
    }

    public function getAge(): ?int
    {
        return $this->age;
    }

    public function setAge(?int $age): static
    {
        $this->age = $age;

        return $this;
    }

    public function isPresent(): bool
    {
        return $this->present;
    }

    public function setPresent(bool $present): static
    {
        $this->present = $present;

        return $this;
    }
}

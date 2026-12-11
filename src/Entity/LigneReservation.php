<?php

namespace App\Entity;

use App\Repository\LigneReservationRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Une ligne du détail de prix d'une réservation : « 2 × Enfant 6-11 ans à 48 € ».
 * Libellé et prix sont recopiés : si le gérant change un tarif plus tard,
 * les réservations déjà faites gardent le prix payé.
 */
#[ORM\Entity(repositoryClass: LigneReservationRepository::class)]
class LigneReservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lignes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Reservation $reservation = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Tarif $tarif = null;

    #[ORM\Column(length: 80)]
    private ?string $libelle = null;

    #[ORM\Column]
    private int $quantite = 1;

    /** Prix unitaire en centimes au moment de la réservation. */
    #[ORM\Column]
    private int $prixUnitaire = 0;

    public function __toString(): string
    {
        return \sprintf('%d × %s', $this->quantite, $this->libelle);
    }

    public function getSousTotal(): int
    {
        return $this->quantite * $this->prixUnitaire;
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

    public function getTarif(): ?Tarif
    {
        return $this->tarif;
    }

    public function setTarif(?Tarif $tarif): static
    {
        $this->tarif = $tarif;

        return $this;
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

    public function getQuantite(): int
    {
        return $this->quantite;
    }

    public function setQuantite(int $quantite): static
    {
        $this->quantite = $quantite;

        return $this;
    }

    public function getPrixUnitaire(): int
    {
        return $this->prixUnitaire;
    }

    public function setPrixUnitaire(int $prixUnitaire): static
    {
        $this->prixUnitaire = $prixUnitaire;

        return $this;
    }
}

<?php

namespace App\Entity;

use App\Repository\CarteCadeauRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Carte cadeau achetée sur la page « Offrir un atelier ».
 * La personne qui la reçoit choisit elle-même son créneau et saisit le code au récapitulatif
 * de réservation. Le solde baisse à chaque utilisation. Valable 1 an.
 */
#[ORM\Entity(repositoryClass: CarteCadeauRepository::class)]
class CarteCadeau
{
    public const ENVOI_EMAIL = 'email';
    public const ENVOI_IMPRIMER = 'imprimer';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Code à saisir (CHZ-4F7K-2026). */
    #[ORM\Column(length: 30, unique: true)]
    private ?string $code = null;

    #[ORM\Column]
    #[Assert\Positive]
    private int $montantInitial = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $solde = 0;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    private ?string $destinataire = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email]
    private ?string $emailDestinataire = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $message = null;

    /** Ce qui est offert, en clair (« Atelier enfant », « Montant libre »). */
    #[ORM\Column(length: 120)]
    private ?string $libelle = null;

    #[ORM\Column(length: 20)]
    private string $envoi = self::ENVOI_EMAIL;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $acheteur = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateAchat = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateExpiration = null;

    /** Achetée avec « Payer sur place » : la carte ne sert qu'une fois réglée à l'atelier (le gérant décoche la case). */
    #[ORM\Column(options: ['default' => false])]
    private bool $aRegler = false;

    public function __construct()
    {
        $this->dateAchat = new \DateTimeImmutable();
        $this->dateExpiration = $this->dateAchat->modify('+1 year');
    }

    public function __toString(): string
    {
        return (string) $this->code;
    }

    public function isUtilisable(?\DateTimeImmutable $le = null): bool
    {
        return !$this->aRegler && $this->solde > 0 && $this->dateExpiration > ($le ?? new \DateTimeImmutable());
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = mb_strtoupper($code);

        return $this;
    }

    public function getMontantInitial(): int
    {
        return $this->montantInitial;
    }

    public function setMontantInitial(int $montantInitial): static
    {
        $this->montantInitial = $montantInitial;

        return $this;
    }

    public function getSolde(): int
    {
        return $this->solde;
    }

    public function setSolde(int $solde): static
    {
        $this->solde = $solde;

        return $this;
    }

    public function getDestinataire(): ?string
    {
        return $this->destinataire;
    }

    public function setDestinataire(string $destinataire): static
    {
        $this->destinataire = $destinataire;

        return $this;
    }

    public function getEmailDestinataire(): ?string
    {
        return $this->emailDestinataire;
    }

    public function setEmailDestinataire(?string $emailDestinataire): static
    {
        $this->emailDestinataire = $emailDestinataire;

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(?string $message): static
    {
        $this->message = $message;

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

    public function getEnvoi(): string
    {
        return $this->envoi;
    }

    public function setEnvoi(string $envoi): static
    {
        $this->envoi = $envoi;

        return $this;
    }

    public function getAcheteur(): ?Utilisateur
    {
        return $this->acheteur;
    }

    public function setAcheteur(?Utilisateur $acheteur): static
    {
        $this->acheteur = $acheteur;

        return $this;
    }

    public function getDateAchat(): ?\DateTimeImmutable
    {
        return $this->dateAchat;
    }

    public function setDateAchat(\DateTimeImmutable $dateAchat): static
    {
        $this->dateAchat = $dateAchat;

        return $this;
    }

    public function getDateExpiration(): ?\DateTimeImmutable
    {
        return $this->dateExpiration;
    }

    public function setDateExpiration(\DateTimeImmutable $dateExpiration): static
    {
        $this->dateExpiration = $dateExpiration;

        return $this;
    }

    public function isARegler(): bool
    {
        return $this->aRegler;
    }

    public function setARegler(bool $aRegler): static
    {
        $this->aRegler = $aRegler;

        return $this;
    }
}

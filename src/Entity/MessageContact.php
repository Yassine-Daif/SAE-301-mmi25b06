<?php

namespace App\Entity;

use App\Repository\MessageContactRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Message envoyé par le formulaire de la page Contact. Le gérant le lit et y répond dans le back-office. */
#[ORM\Entity(repositoryClass: MessageContactRepository::class)]
#[ORM\Index(name: 'idx_message_contact_lu', fields: ['lu'])]
class MessageContact
{
    public const SUJETS = [
        'Un atelier ou une réservation' => 'reservation',
        'Un anniversaire ou un groupe' => 'groupe',
        'La boutique ou une commande' => 'boutique',
        'Autre chose' => 'autre',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Indiquez votre nom.')]
    #[Assert\Length(max: 100)]
    private string $nom = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'Indiquez votre e-mail, pour que l\'on puisse vous répondre.')]
    #[Assert\Email(message: 'Cet e-mail ne semble pas valide.')]
    #[Assert\Length(max: 180)]
    private string $email = '';

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: 'Choisissez le sujet de votre demande.')]
    #[Assert\Choice(choices: self::SUJETS, message: 'Choisissez le sujet de votre demande.')]
    private string $sujet = '';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Écrivez votre message.')]
    #[Assert\Length(min: 10, max: 1000, minMessage: 'Votre message est un peu court (10 caractères au moins).', maxMessage: 'Votre message est trop long (1 000 caractères au plus).')]
    private string $message = '';

    #[ORM\Column]
    private \DateTimeImmutable $envoyeLe;

    #[ORM\Column]
    private bool $lu = false;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $reponse = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $reponduLe = null;

    public function __construct()
    {
        $this->envoyeLe = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function setNom(?string $nom): static { $this->nom = trim((string) $nom); return $this; }
    public function getEmail(): string { return $this->email; }
    public function setEmail(?string $email): static { $this->email = trim((string) $email); return $this; }
    public function getSujet(): string { return $this->sujet; }
    public function setSujet(?string $sujet): static { $this->sujet = (string) $sujet; return $this; }
    public function getSujetLibelle(): string { return (string) array_search($this->sujet, self::SUJETS, true); }
    public function getMessage(): string { return $this->message; }
    public function setMessage(?string $message): static { $this->message = trim((string) $message); return $this; }
    public function getEnvoyeLe(): \DateTimeImmutable { return $this->envoyeLe; }
    public function setEnvoyeLe(\DateTimeImmutable $envoyeLe): static { $this->envoyeLe = $envoyeLe; return $this; }
    public function isLu(): bool { return $this->lu; }
    public function setLu(bool $lu): static { $this->lu = $lu; return $this; }
    public function getReponse(): ?string { return $this->reponse; }
    public function getReponduLe(): ?\DateTimeImmutable { return $this->reponduLe; }

    public function repondre(string $reponse): static
    {
        $this->reponse = trim($reponse);
        $this->reponduLe = new \DateTimeImmutable();
        $this->lu = true;

        return $this;
    }

    public function __toString(): string
    {
        return $this->nom.' : '.$this->getSujetLibelle();
    }
}

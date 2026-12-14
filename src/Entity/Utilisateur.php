<?php

namespace App\Entity;

use App\Repository\UtilisateurRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Un compte : une famille (parent qui réserve et achète) ou le gérant (ROLE_ADMIN).
 * Les membres de la famille (enfants, grand-parent…) sont des Profil rattachés au compte :
 * un seul e-mail et un seul mot de passe pour toute la famille.
 */
#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[UniqueEntity(fields: ['email'], message: 'Un compte existe déjà avec cet e-mail.')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Email]
    private ?string $email = null;

    /** @var list<string> */
    #[ORM\Column]
    private array $roles = [];

    /** Mot de passe haché (jamais en clair). */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    private ?string $prenom = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    private ?string $nom = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $telephone = null;

    /**
     * Code à 4 chiffres, haché comme un mot de passe : il faut le saisir pour quitter la zone enfants.
     * Un enfant ne tombe donc jamais seul sur un prix ou un paiement.
     */
    #[ORM\Column(nullable: true)]
    private ?string $codeParent = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateInscription = null;

    /** Dernier enregistrement de la page « Mes informations ». */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $informationsModifieesLe = null;

    /** @var Collection<int, Profil> */
    #[ORM\OneToMany(targetEntity: Profil::class, mappedBy: 'utilisateur', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => \SortDirection::Ascending])]
    private Collection $profils;

    /** @var Collection<int, Reservation> */
    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'utilisateur')]
    #[ORM\OrderBy(['dateCreation' => \SortDirection::Descending])]
    private Collection $reservations;

    /** @var Collection<int, Commande> */
    #[ORM\OneToMany(targetEntity: Commande::class, mappedBy: 'utilisateur')]
    #[ORM\OrderBy(['dateCommande' => \SortDirection::Descending])]
    private Collection $commandes;

    public function __construct()
    {
        $this->profils = new ArrayCollection();
        $this->reservations = new ArrayCollection();
        $this->commandes = new ArrayCollection();
        $this->dateInscription = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return $this->getNomComplet();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /** @param list<string> $roles */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    public function isAdmin(): bool
    {
        return \in_array('ROLE_ADMIN', $this->roles, true);
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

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

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getNomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom);
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): static
    {
        $this->telephone = $telephone;

        return $this;
    }

    public function getCodeParent(): ?string
    {
        return $this->codeParent;
    }

    public function setCodeParent(?string $codeParent): static
    {
        $this->codeParent = $codeParent;

        return $this;
    }

    public function getDateInscription(): ?\DateTimeImmutable
    {
        return $this->dateInscription;
    }

    public function setDateInscription(\DateTimeImmutable $dateInscription): static
    {
        $this->dateInscription = $dateInscription;

        return $this;
    }

    /** @return Collection<int, Profil> */
    public function getProfils(): Collection
    {
        return $this->profils;
    }

    /** @return list<Profil> */
    public function getProfilsEnfants(): array
    {
        return array_values($this->profils->filter(static fn (Profil $p) => $p->isEnfant())->toArray());
    }

    public function addProfil(Profil $profil): static
    {
        if (!$this->profils->contains($profil)) {
            $this->profils->add($profil);
            $profil->setUtilisateur($this);
        }

        return $this;
    }

    public function removeProfil(Profil $profil): static
    {
        $this->profils->removeElement($profil);

        return $this;
    }

    /** @return Collection<int, Reservation> */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    /** @return Collection<int, Commande> */
    public function getCommandes(): Collection
    {
        return $this->commandes;
    }

    /** Ne garde pas le hash du mot de passe dans la session (recommandation Symfony). */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', (string) $this->password);

        return $data;
    }

    public function getInformationsModifieesLe(): ?\DateTimeImmutable
    {
        return $this->informationsModifieesLe;
    }

    public function setInformationsModifieesLe(?\DateTimeImmutable $informationsModifieesLe): static
    {
        $this->informationsModifieesLe = $informationsModifieesLe;

        return $this;
    }
}

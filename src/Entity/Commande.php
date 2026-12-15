<?php

namespace App\Entity;

use App\Repository\CommandeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Une commande de la boutique, créée au paiement (simulé) du panier.
 * Retrait à l'atelier : pas de livraison, donc pas d'adresse ni de frais de port.
 * Cycle : a_preparer (payée) → prete → retiree ; ou annulee.
 */
#[ORM\Entity(repositoryClass: CommandeRepository::class)]
#[ORM\Index(name: 'idx_commande_statut', fields: ['statut'])]
class Commande
{
    public const STATUT_A_PREPARER = 'a_preparer';
    public const STATUT_PRETE = 'prete';
    public const STATUT_RETIREE = 'retiree';
    public const STATUT_ANNULEE = 'annulee';

    public const STATUTS = [
        'Payée, à préparer' => self::STATUT_A_PREPARER,
        'Prête à retirer' => self::STATUT_PRETE,
        'Retirée' => self::STATUT_RETIREE,
        'Annulée' => self::STATUT_ANNULEE,
    ];

    /** Regroupement des statuts pour Mes commandes : compteurs et filtre. */
    public const ETAT_EN_COURS = 'en_cours';
    public const ETAT_TERMINEE = 'terminee';
    public const ETAT_ANNULEE = 'annulee';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    private ?string $numero = null;

    #[ORM\ManyToOne(inversedBy: 'commandes')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $utilisateur = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateCommande = null;

    #[ORM\Column(length: 20)]
    private string $statut = self::STATUT_A_PREPARER;

    /** Total en centimes. */
    #[ORM\Column]
    private int $total = 0;

    #[ORM\Column(length: 20)]
    private string $modePaiement = Reservation::PAIEMENT_CARTE;

    /** @var Collection<int, LigneCommande> */
    #[ORM\OneToMany(targetEntity: LigneCommande::class, mappedBy: 'commande', cascade: ['persist'], orphanRemoval: true)]
    private Collection $lignes;

    public function __construct()
    {
        $this->lignes = new ArrayCollection();
        $this->dateCommande = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return (string) $this->numero;
    }

    public function getStatutLibelle(): string
    {
        if (self::STATUT_A_PREPARER === $this->statut && Reservation::PAIEMENT_SUR_PLACE === $this->modePaiement) {
            return 'À régler au retrait';
        }

        return (string) array_search($this->statut, self::STATUTS, true);
    }

    public function getEtat(): string
    {
        return match ($this->statut) {
            self::STATUT_RETIREE => self::ETAT_TERMINEE,
            self::STATUT_ANNULEE => self::ETAT_ANNULEE,
            default => self::ETAT_EN_COURS,
        };
    }

    public function getNbArticles(): int
    {
        return array_sum(array_map(static fn (LigneCommande $l) => $l->getQuantite(), $this->lignes->toArray()));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumero(): ?string
    {
        return $this->numero;
    }

    public function setNumero(string $numero): static
    {
        $this->numero = $numero;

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

    public function getDateCommande(): ?\DateTimeImmutable
    {
        return $this->dateCommande;
    }

    public function setDateCommande(\DateTimeImmutable $dateCommande): static
    {
        $this->dateCommande = $dateCommande;

        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getTotal(): int
    {
        return $this->total;
    }

    public function setTotal(int $total): static
    {
        $this->total = $total;

        return $this;
    }

    public function getModePaiement(): string
    {
        return $this->modePaiement;
    }

    public function setModePaiement(string $modePaiement): static
    {
        $this->modePaiement = $modePaiement;

        return $this;
    }

    /** @return Collection<int, LigneCommande> */
    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function addLigne(LigneCommande $ligne): static
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
            $ligne->setCommande($this);
        }

        return $this;
    }

    public function removeLigne(LigneCommande $ligne): static
    {
        $this->lignes->removeElement($ligne);

        return $this;
    }
}

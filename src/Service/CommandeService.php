<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Produit;
use App\Entity\Utilisateur;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Transforme le panier en commande payée.
 * Tout se passe dans UNE transaction, avec un verrou sur chaque produit (SELECT … FOR UPDATE) :
 * si deux clients achètent le dernier kit en même temps, le second attend le premier,
 * relit le stock à jour et reçoit un message clair au lieu de faire passer le stock sous zéro.
 */
final class CommandeService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PanierService $panier,
        private readonly Numerotation $numerotation,
        private readonly Notificateur $notificateur,
    ) {
    }

    /**
     * @throws \DomainException si le panier est vide ou si un stock ne suffit plus
     */
    public function passer(Utilisateur $client, string $modePaiement): Commande
    {
        $lignes = $this->panier->lignes();
        if (!$lignes) {
            throw new \DomainException('Votre panier est vide.');
        }

        $commande = $this->em->wrapInTransaction(function () use ($lignes, $client, $modePaiement): Commande {
            $commande = (new Commande())
                ->setNumero($this->numerotation->nouveau('CMD'))
                ->setUtilisateur($client)
                ->setModePaiement($modePaiement);
            $total = 0;
            foreach ($lignes as $ligne) {
                /** @var Produit $produit relu en base et verrouillé jusqu'à la fin de la transaction */
                $produit = $this->em->find(Produit::class, $ligne['produit']->getId(), LockMode::PESSIMISTIC_WRITE);
                $this->em->refresh($produit);
                if ($produit->getStock() < $ligne['quantite']) {
                    throw new \DomainException(\sprintf('Il ne reste que %d « %s ». Modifiez la quantité dans votre panier.', $produit->getStock(), $produit->getNom()));
                }
                $produit->setStock($produit->getStock() - $ligne['quantite']);
                $commande->addLigne((new LigneCommande())
                    ->setProduit($produit)->setLibelle($produit->getNom())
                    ->setQuantite($ligne['quantite'])->setPrixUnitaire($produit->getPrix()));
                $total += $ligne['quantite'] * $produit->getPrix();
            }
            $commande->setTotal($total);
            $this->em->persist($commande);

            return $commande;
        });

        $this->panier->vider();
        $this->notificateur->envoyer($client->getEmail(), 'Votre commande '.$commande->getNumero(), 'commande', ['commande' => $commande]);

        return $commande;
    }

    /**
     * Le gérant change le statut d'une commande. « Prête » prévient le client par e-mail ;
     * « Annulée » remet les articles en stock (remboursement simulé).
     */
    public function changerStatut(Commande $commande, string $statut): void
    {
        if (!\in_array($statut, Commande::STATUTS, true) || Commande::STATUT_ANNULEE === $commande->getStatut()) {
            throw new \DomainException('Ce changement de statut n\'est pas possible.');
        }
        $this->em->wrapInTransaction(function () use ($commande, $statut) {
            if (Commande::STATUT_ANNULEE === $statut) {
                foreach ($commande->getLignes() as $ligne) {
                    if ($produit = $ligne->getProduit()) {
                        $produit = $this->em->find(Produit::class, $produit->getId(), LockMode::PESSIMISTIC_WRITE);
                        $produit->setStock($produit->getStock() + $ligne->getQuantite());
                    }
                }
            }
            $commande->setStatut($statut);
        });
        if (Commande::STATUT_PRETE === $statut) {
            $this->notificateur->envoyer($commande->getUtilisateur()->getEmail(), 'Votre commande '.$commande->getNumero().' est prête', 'commande_prete', ['commande' => $commande]);
        }
    }
}

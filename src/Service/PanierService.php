<?php

namespace App\Service;

use App\Entity\Produit;
use App\Repository\ProduitRepository;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Le panier de la boutique, rangé dans la SESSION : [id du produit => quantité].
 * Pas besoin de compte pour remplir un panier ; il ne devient une Commande (en base) qu'au paiement.
 * On ne garde que l'id et la quantité : nom, prix et stock sont relus en base à chaque affichage,
 * donc toujours justes. La quantité ne dépasse jamais le stock.
 *
 * Les réservations d'ateliers ne passent pas par ce panier : elles ont leur propre parcours en 3 étapes
 * (participants, récapitulatif, paiement), parce qu'il faut vérifier les places et les âges.
 */
final class PanierService
{
    private const CLE = 'panier';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ProduitRepository $produits,
    ) {
    }

    /** Ajoute des exemplaires et renvoie la quantité finale (limitée au stock). */
    public function ajouter(Produit $produit, int $quantite = 1): int
    {
        return $this->fixer($produit, ($this->contenu()[$produit->getId()] ?? 0) + max(1, $quantite));
    }

    /** Remplace la quantité (0 = retirer) et renvoie la quantité finale. */
    public function fixer(Produit $produit, int $quantite): int
    {
        $contenu = $this->contenu();
        $quantite = max(0, min($quantite, $produit->getStock()));
        if (0 === $quantite) {
            unset($contenu[$produit->getId()]);
        } else {
            $contenu[$produit->getId()] = $quantite;
        }
        $this->requestStack->getSession()->set(self::CLE, $contenu);

        return $quantite;
    }

    public function vider(): void
    {
        $this->requestStack->getSession()->remove(self::CLE);
    }

    /**
     * Les lignes du panier avec les produits relus en base.
     * Un produit retiré du catalogue disparaît ; une quantité devenue trop grande est ramenée au stock.
     *
     * @return list<array{produit: Produit, quantite: int, sousTotal: int, ajustee: bool}>
     */
    public function lignes(): array
    {
        $contenu = $this->contenu();
        if (!$contenu) {
            return [];
        }
        $lignes = [];
        foreach ($this->produits->findBy(['id' => array_keys($contenu), 'actif' => true]) as $produit) {
            $voulue = $contenu[$produit->getId()];
            $quantite = min($voulue, $produit->getStock());
            if ($quantite > 0) {
                $lignes[] = ['produit' => $produit, 'quantite' => $quantite, 'sousTotal' => $quantite * $produit->getPrix(), 'ajustee' => $quantite < $voulue];
            }
        }

        return $lignes;
    }

    public function total(): int
    {
        return array_sum(array_column($this->lignes(), 'sousTotal'));
    }

    /** Nombre d'articles, pour la pastille de l'en-tête (sans requête en base). */
    public function nombreArticles(): int
    {
        return array_sum($this->contenu());
    }

    /** @return array<int, int> */
    private function contenu(): array
    {
        $session = $this->requestStack->getSession();

        return $session->get(self::CLE, []);
    }
}

<?php

namespace App\Service;

use App\Entity\CarteCadeau;
use App\Entity\Creneau;
use App\Entity\Reduction;
use App\Entity\Tarif;
use App\Repository\ReductionRepository;

/**
 * Calcule le prix d'une réservation, ligne par ligne, pour l'afficher en clair au client.
 *
 * Règles, dans cet ordre :
 *  1. Brut = somme (quantité × prix de la formule).
 *  2. Réduction « 2e enfant » (règle fratrie, réglable par le gérant) : la première formule « un enfant »
 *     est au plein tarif, chaque formule « un enfant » suivante a la réduction.
 *     Les formules à plusieurs enfants (Famille) sont déjà un forfait : pas de réduction en plus.
 *  3. Code partenaire, appliqué sur le montant après la réduction fratrie.
 *  4. Carte cadeau : ce n'est pas une réduction, c'est un moyen de payer. Elle couvre tout ou partie du total.
 * Tous les montants sont en centimes (entiers, sans erreur d'arrondi).
 */
final class TarifCalculateur
{
    public function __construct(private readonly ReductionRepository $reductions)
    {
    }

    /**
     * @param array<int, int> $formules id du tarif => quantité
     *
     * @return array{
     *     lignes: list<array{tarif: Tarif, quantite: int, prixUnitaire: int, sousTotal: int}>,
     *     brut: int,
     *     remises: list<array{libelle: string, montant: int}>,
     *     reduction: int,
     *     total: int,
     *     carteCadeau: int,
     *     aPayer: int,
     *     nbPlaces: int,
     *     nbEnfants: int,
     *     nbAdultes: int
     * }
     */
    public function calculer(Creneau $creneau, array $formules, ?Reduction $code = null, ?CarteCadeau $carte = null): array
    {
        $lignes = [];
        $brut = $places = $enfants = $adultes = 0;
        $unitesUnEnfant = [];

        foreach ($creneau->getActivite()->getTarifsActifs() as $tarif) {
            $quantite = max(0, (int) ($formules[$tarif->getId()] ?? 0));
            if (0 === $quantite) {
                continue;
            }
            $sousTotal = $quantite * $tarif->getPrix();
            $lignes[] = ['tarif' => $tarif, 'quantite' => $quantite, 'prixUnitaire' => $tarif->getPrix(), 'sousTotal' => $sousTotal];
            $brut += $sousTotal;
            $places += $quantite * $tarif->getNbPlaces();
            $enfants += $quantite * $tarif->getNbEnfants();
            $adultes += $quantite * $tarif->getNbAdultes();
            if (1 === $tarif->getNbEnfants()) {
                array_push($unitesUnEnfant, ...array_fill(0, $quantite, $tarif->getPrix()));
            }
        }

        $remises = [];
        $fratrie = $this->reductions->findFratrie();
        if ($fratrie && \count($unitesUnEnfant) > 1) {
            // On garde au plein tarif la formule la plus chère : le client paie toujours le moins possible.
            rsort($unitesUnEnfant);
            $montant = array_sum(array_map(static fn (int $prix) => $fratrie->calculer($prix), \array_slice($unitesUnEnfant, 1)));
            $remises[] = ['libelle' => $fratrie->getLibelle().' ('.$fratrie->getValeurLibelle().')', 'montant' => $montant];
        }

        $apresFratrie = $brut - array_sum(array_column($remises, 'montant'));
        if ($code && $code->isUtilisable()) {
            $remises[] = ['libelle' => 'Code '.$code->getCode().' ('.$code->getValeurLibelle().')', 'montant' => $code->calculer($apresFratrie)];
        }

        $reduction = array_sum(array_column($remises, 'montant'));
        $total = max(0, $brut - $reduction);
        $parCarte = $carte && $carte->isUtilisable() ? min($carte->getSolde(), $total) : 0;

        return [
            'lignes' => $lignes,
            'brut' => $brut,
            'remises' => $remises,
            'reduction' => $reduction,
            'total' => $total,
            'carteCadeau' => $parCarte,
            'aPayer' => $total - $parCarte,
            'nbPlaces' => $places,
            'nbEnfants' => $enfants,
            'nbAdultes' => $adultes,
        ];
    }
}

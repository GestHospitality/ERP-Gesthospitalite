<?php

namespace App\Services\Stock;

use App\Contracts\Stock\StockService as StockContract;
use App\Exceptions\BusinessRuleException;
use App\Models\Stock\MouvementStock;
use App\Models\Stock\Produit;
use Illuminate\Support\Facades\Auth;

/**
 * M3 Stocks : entrées valorisées au CUMP, sorties (produits de ménage), pertes.
 * Toujours appelé dans une transaction ouverte par l'appelant.
 */
class StockService implements StockContract
{
    public function sortir(int $produitId, string $quantite, string $origine, string $type = 'SORTIE_MENAGE', ?string $motif = null, ?int $tacheId = null): array
    {
        $this->exigerPositive($quantite);
        $produit = Produit::lockForUpdate()->findOrFail($produitId);

        // RG-M3-02 : jamais de stock négatif
        if (bccomp((string) $produit->quantite, $quantite, 4) < 0) {
            throw new BusinessRuleException('RG-M3-02', "Stock insuffisant pour « {$produit->libelle} ».", [
                'produit_id' => $produit->id,
                'libelle' => $produit->libelle,
                'disponible' => (string) $produit->quantite,
                'demande' => $quantite,
                'manquant' => bcsub($quantite, (string) $produit->quantite, 4),
            ]);
        }

        $produit->quantite = bcsub((string) $produit->quantite, $quantite, 4);
        $produit->save();
        $mvt = $this->tracer($produit, $type, $quantite, (string) $produit->cump, $origine, $motif, $tacheId);

        return ['mouvement_id' => $mvt->id, 'cout_unitaire' => (string) $produit->cump];
    }

    /** RG-M3-03 : entrée en stock, nouveau CUMP = (Q × CUMP + q × prix) / (Q + q). */
    public function entrer(int $produitId, string $quantite, string $prixUnitaire, string $origine): MouvementStock
    {
        $this->exigerPositive($quantite);
        $produit = Produit::lockForUpdate()->findOrFail($produitId);
        $q = (string) $produit->quantite;
        $total = bcadd($q, $quantite, 4);
        $valeur = bcadd(bcmul($q, (string) $produit->cump, 8), bcmul($quantite, $prixUnitaire, 8), 8);
        $produit->cump = bccomp($q, '0', 4) <= 0 ? $prixUnitaire : bcdiv($valeur, $total, 4);
        $produit->quantite = $total;
        $produit->save();

        return $this->tracer($produit, 'ENTREE', $quantite, $prixUnitaire, $origine);
    }

    /** RG-M3-05 : perte ou casse, motif obligatoire. */
    public function perte(int $produitId, string $quantite, string $motif): array
    {
        if (trim($motif) === '') {
            throw new BusinessRuleException('RG-M3-05', 'Le motif de la perte est obligatoire.');
        }

        return $this->sortir($produitId, $quantite, 'PERTE', 'PERTE', $motif);
    }

    private function exigerPositive(string $quantite): void
    {
        if (bccomp($quantite, '0', 4) <= 0) {
            throw new BusinessRuleException('RG-M3-01', 'La quantité doit être positive.');
        }
    }

    private function tracer(Produit $produit, string $type, string $quantite, string $cout, string $origine, ?string $motif = null, ?int $tacheId = null): MouvementStock
    {
        return MouvementStock::create([
            'produit_id' => $produit->id,
            'type' => $type,
            'quantite' => $quantite,
            'cout_unitaire' => $cout,
            'cump_apres' => $produit->cump,
            'stock_apres' => $produit->quantite,
            'origine' => $origine,
            'motif' => $motif,
            'tache_menage_id' => $tacheId,
            'user_id' => Auth::id(),
        ]);
    }
}

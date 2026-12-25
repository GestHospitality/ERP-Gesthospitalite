<?php

namespace App\Contracts\Stock;

use App\Exceptions\BusinessRuleException;

/**
 * I-01 (M2 → M3) – Sortie des produits utilisés pour préparer une chambre.
 * L'appelant ouvre la transaction (DB::transaction).
 */
interface StockService
{
    /**
     * @param  string  $quantite  décimal (14,4) sous forme de chaîne
     * @return array{mouvement_id: int, cout_unitaire: string} CUMP au moment de la sortie
     *
     * @throws BusinessRuleException RG-M3-02 si le stock deviendrait négatif
     */
    public function sortir(int $produitId, string $quantite, string $origine, string $type = 'SORTIE_MENAGE', ?string $motif = null, ?int $tacheId = null): array;
}

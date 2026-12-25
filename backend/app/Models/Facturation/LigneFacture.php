<?php

namespace App\Models\Facturation;

use Illuminate\Database\Eloquent\Model;

class LigneFacture extends Model
{
    protected $table = 'lignes_facture';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['quantite' => 'decimal:4', 'prix_unitaire_ttc' => 'decimal:2', 'tva_taux' => 'decimal:2', 'montant_ht' => 'decimal:2', 'montant_ttc' => 'decimal:2'];
    }
}

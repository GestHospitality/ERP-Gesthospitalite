<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneCommandeAchat extends Model
{
    protected $table = 'lignes_commande_achat';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['quantite' => 'decimal:4', 'prix_unitaire_ht' => 'decimal:4', 'quantite_recue' => 'decimal:4'];
    }

    public function produit(): BelongsTo
    {
        return $this->belongsTo(Produit::class);
    }
}

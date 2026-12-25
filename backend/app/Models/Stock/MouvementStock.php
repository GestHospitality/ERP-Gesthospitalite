<?php

namespace App\Models\Stock;

use App\Models\Housekeeping\TacheMenage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MouvementStock extends Model
{
    protected $table = 'mouvements_stock';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['quantite' => 'decimal:4', 'cout_unitaire' => 'decimal:4', 'cump_apres' => 'decimal:4', 'stock_apres' => 'decimal:4'];
    }

    public function produit(): BelongsTo
    {
        return $this->belongsTo(Produit::class);
    }

    public function tacheMenage(): BelongsTo
    {
        return $this->belongsTo(TacheMenage::class);
    }
}

<?php

namespace App\Models\Facturation;

use App\Models\Hebergement\Reservation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Facture de séjour : nuitées et options petit-déjeuner / déjeuner. */
class Facture extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['statut' => 'A_PAYER'];

    protected function casts(): array
    {
        return ['total_ht' => 'decimal:2', 'total_tva' => 'decimal:2', 'total_ttc' => 'decimal:2'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneFacture::class);
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }

    public function resteAPayer(): string
    {
        return bcsub((string) $this->total_ttc, (string) $this->paiements()->sum('montant'), 2);
    }
}

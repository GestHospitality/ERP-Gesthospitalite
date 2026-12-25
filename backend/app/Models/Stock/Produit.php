<?php

namespace App\Models\Stock;

use App\Models\Admin\CategorieProduit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Produit ou fourniture suivi en stock, valorisé au coût unitaire moyen pondéré (CUMP). */
class Produit extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['quantite' => 0, 'cump' => 0, 'seuil_alerte' => 0, 'quantite_par_menage' => 0, 'actif' => true];

    protected $appends = ['en_alerte', 'valeur'];

    protected function casts(): array
    {
        return [
            'quantite' => 'decimal:4',
            'cump' => 'decimal:4',
            'seuil_alerte' => 'decimal:4',
            'quantite_par_menage' => 'decimal:4',
            'actif' => 'boolean',
        ];
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(CategorieProduit::class, 'categorie_id');
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementStock::class);
    }

    /** Alerte quand la quantité atteint le seuil minimum. */
    public function getEnAlerteAttribute(): bool
    {
        return bccomp((string) $this->quantite, (string) $this->seuil_alerte, 4) <= 0 && bccomp((string) $this->seuil_alerte, '0', 4) > 0;
    }

    public function getValeurAttribute(): string
    {
        return bcadd(bcmul((string) $this->quantite, (string) $this->cump, 4), '0.005', 2);
    }
}

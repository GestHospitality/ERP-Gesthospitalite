<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Commande fournisseur : brouillon → envoyée → reçue (entrée en stock). */
class CommandeAchat extends Model
{
    protected $table = 'commandes_achat';

    protected $guarded = ['id'];

    protected $attributes = ['statut' => 'BROUILLON', 'total_ht' => 0];

    protected function casts(): array
    {
        return ['date_commande' => 'date', 'date_livraison_prevue' => 'date', 'recue_le' => 'datetime', 'total_ht' => 'decimal:2'];
    }

    public function fournisseur(): BelongsTo
    {
        return $this->belongsTo(Fournisseur::class);
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneCommandeAchat::class, 'commande_id');
    }
}

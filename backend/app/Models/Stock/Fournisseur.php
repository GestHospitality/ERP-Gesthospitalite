<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fournisseur extends Model
{
    protected $guarded = ['id'];

    public function commandes(): HasMany
    {
        return $this->hasMany(CommandeAchat::class);
    }
}

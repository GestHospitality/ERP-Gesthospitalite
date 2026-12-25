<?php

namespace App\Models\Admin;

use App\Models\Stock\Produit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategorieProduit extends Model
{
    protected $table = 'categories_produits';

    protected $guarded = ['id'];

    public function produits(): HasMany
    {
        return $this->hasMany(Produit::class, 'categorie_id');
    }
}

<?php

namespace App\Models\Admin;

use App\Models\Hebergement\Chambre;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Type de chambre ou de suite, avec sa capacité et son tarif par nuit. */
class TypeChambre extends Model
{
    protected $table = 'types_chambre';

    protected $guarded = ['id'];

    protected $attributes = ['categorie' => 'CHAMBRE'];

    protected function casts(): array
    {
        return ['prix_nuit_ttc' => 'decimal:2', 'capacite' => 'integer'];
    }

    public function chambres(): HasMany
    {
        return $this->hasMany(Chambre::class, 'type_id');
    }
}

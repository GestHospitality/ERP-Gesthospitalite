<?php

namespace App\Models\Hebergement;

use App\Models\Admin\TypeChambre;
use App\Models\Housekeeping\TacheMenage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Chambre ou suite et son état (« Disponible », « À nettoyer »…). */
class Chambre extends Model
{
    public const ETATS = ['DISPONIBLE', 'OCCUPEE', 'A_NETTOYER', 'EN_NETTOYAGE', 'A_CONTROLER', 'HORS_SERVICE'];

    protected $guarded = ['id'];

    protected $attributes = ['etat' => 'DISPONIBLE'];

    public function type(): BelongsTo
    {
        return $this->belongsTo(TypeChambre::class, 'type_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function taches(): HasMany
    {
        return $this->hasMany(TacheMenage::class);
    }
}

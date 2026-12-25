<?php

namespace App\Models\Hebergement;

use App\Models\Facturation\Facture;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['statut' => 'CONFIRMEE', 'adultes' => 1, 'enfants' => 0, 'petit_dejeuner' => false, 'dejeuner' => false];

    protected function casts(): array
    {
        return [
            'date_arrivee' => 'date',
            'date_depart' => 'date',
            'arrivee_le' => 'datetime',
            'depart_le' => 'datetime',
            'petit_dejeuner' => 'boolean',
            'dejeuner' => 'boolean',
            'prix_nuit_ttc' => 'decimal:2',
            'prix_petit_dejeuner' => 'decimal:2',
            'prix_dejeuner' => 'decimal:2',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function chambre(): BelongsTo
    {
        return $this->belongsTo(Chambre::class);
    }

    public function facture(): HasOne
    {
        return $this->hasOne(Facture::class);
    }

    public function nuits(): int
    {
        return (int) $this->date_arrivee->diffInDays($this->date_depart);
    }

    public function personnes(): int
    {
        return $this->adultes + $this->enfants;
    }
}

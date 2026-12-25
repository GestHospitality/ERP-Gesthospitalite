<?php

namespace App\Models\Housekeeping;

use App\Models\Hebergement\Chambre;
use App\Models\Hebergement\Reservation;
use App\Models\Stock\MouvementStock;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Ménage à faire sur une chambre : à attribuer → attribuée → à contrôler → contrôlée. */
class TacheMenage extends Model
{
    protected $table = 'taches_menage';

    protected $guarded = ['id'];

    protected $attributes = ['statut' => 'A_ATTRIBUER', 'nb_refus' => 0];

    protected function casts(): array
    {
        return ['date' => 'date', 'attribuee_le' => 'datetime', 'terminee_le' => 'datetime', 'controlee_le' => 'datetime'];
    }

    public function chambre(): BelongsTo
    {
        return $this->belongsTo(Chambre::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(AgentMenage::class, 'agent_id');
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function controleur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'controleur_id');
    }

    public function consommations(): HasMany
    {
        return $this->hasMany(MouvementStock::class, 'tache_menage_id');
    }
}

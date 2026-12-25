<?php

namespace App\Models\Housekeeping;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Agent de ménage : fait uniquement le ménage, sans compte de connexion (liste tenue par la gouvernante générale). */
class AgentMenage extends Model
{
    protected $table = 'agents_menage';

    protected $guarded = ['id'];

    protected $attributes = ['actif' => true];

    protected function casts(): array
    {
        return ['actif' => 'boolean'];
    }

    public function taches(): HasMany
    {
        return $this->hasMany(TacheMenage::class, 'agent_id');
    }
}

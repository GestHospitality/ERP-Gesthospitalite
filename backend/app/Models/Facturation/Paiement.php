<?php

namespace App\Models\Facturation;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Paiement extends Model
{
    public const MODES = ['ESPECES', 'CARTE', 'VIREMENT', 'CHEQUE'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['montant' => 'decimal:2'];
    }

    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class);
    }

    public function caissier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

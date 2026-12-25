<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

/** Rôle de l'ERP : ADM, DIR, REC, HSK, MAG, CAI. */
class Role extends Model
{
    public const ADMIN = 'ADM';

    public const DIRECTEUR = 'DIR';

    public const RECEPTIONNISTE = 'REC';

    public const HOUSEKEEPING = 'HSK';

    public const MAGASINIER = 'MAG';

    public const CAISSIER = 'CAI';

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];
}

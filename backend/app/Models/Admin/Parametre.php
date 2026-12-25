<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

/** Paramètre de l'hôtel (prix des options, TVA…), lu avec Parametre::valeur('cle'). */
class Parametre extends Model
{
    protected $primaryKey = 'cle';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    public static function valeur(string $cle, string $defaut = '0'): string
    {
        return (string) (static::whereKey($cle)->value('valeur') ?? $defaut);
    }
}

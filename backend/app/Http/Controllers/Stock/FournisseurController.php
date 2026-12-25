<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\CrudController;
use App\Models\Stock\Fournisseur;
use Illuminate\Database\Eloquent\Model;

class FournisseurController extends CrudController
{
    protected string $model = Fournisseur::class;

    protected array $recherche = ['nom', 'contact', 'telephone'];

    protected string $tri = 'nom';

    protected function regles(?Model $existant): array
    {
        return [
            'nom' => ['required', 'string', 'max:150'],
            'contact' => ['nullable', 'string', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'ice' => ['nullable', 'string', 'max:20'],
        ];
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Models\Admin\TypeChambre;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TypeChambreController extends CrudController
{
    protected string $model = TypeChambre::class;

    protected array $recherche = ['code', 'libelle'];

    protected string $tri = 'prix_nuit_ttc';

    protected function requete(Request $request): Builder
    {
        return parent::requete($request)->withCount('chambres');
    }

    protected function regles(?Model $existant): array
    {
        return [
            'code' => ['required', 'string', 'max:10', Rule::unique('types_chambre')->ignore($existant)],
            'libelle' => ['required', 'string', 'max:100'],
            'categorie' => ['required', 'in:CHAMBRE,SUITE'],
            'capacite' => ['required', 'integer', 'min:1', 'max:10'],
            'prix_nuit_ttc' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}

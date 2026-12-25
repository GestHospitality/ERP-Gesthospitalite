<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Models\Admin\CategorieProduit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategorieProduitController extends CrudController
{
    protected string $model = CategorieProduit::class;

    protected array $recherche = ['libelle'];

    protected string $tri = 'libelle';

    protected function requete(Request $request): Builder
    {
        return parent::requete($request)->withCount('produits');
    }

    protected function regles(?Model $existant): array
    {
        return ['libelle' => ['required', 'string', 'max:100', Rule::unique('categories_produits')->ignore($existant)]];
    }
}

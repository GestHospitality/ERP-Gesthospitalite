<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\CrudController;
use App\Models\Stock\Produit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Produits et fournitures de l'hôtel. La quantité et le CUMP ne changent que par les mouvements de stock. */
class ProduitController extends CrudController
{
    protected string $model = Produit::class;

    protected array $recherche = ['code', 'libelle'];

    protected array $with = ['categorie:id,libelle'];

    protected string $tri = 'libelle';

    protected function requete(Request $request): Builder
    {
        return parent::requete($request)
            ->when($request->query('categorie_id'), fn ($q, $c) => $q->where('categorie_id', $c))
            ->when($request->boolean('alertes'), fn ($q) => $q->where('seuil_alerte', '>', 0)->whereColumn('quantite', '<=', 'seuil_alerte'));
    }

    public function index(Request $request): JsonResponse
    {
        $reponse = parent::index($request)->getData(true);
        $tous = Produit::all();
        $reponse['meta'] += [
            'valeur_totale' => $tous->reduce(fn ($t, $p) => bcadd($t, $p->valeur, 2), '0'),
            'alertes' => $tous->where('en_alerte', true)->count(),
        ];

        return response()->json($reponse);
    }

    protected function regles(?Model $existant): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('produits')->ignore($existant)],
            'libelle' => ['required', 'string', 'max:150'],
            'categorie_id' => ['nullable', 'exists:categories_produits,id'],
            'unite' => ['required', 'string', 'max:15'],
            'seuil_alerte' => ['required', 'numeric', 'min:0'],
            'quantite_par_menage' => ['sometimes', 'numeric', 'min:0'],
            'actif' => ['sometimes', 'boolean'],
        ];
    }
}

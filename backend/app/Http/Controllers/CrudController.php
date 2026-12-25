<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * CRUD générique pour les tables de référence (liste paginée avec recherche, création, modification, suppression).
 * Une sous-classe donne le modèle, les règles de validation, les colonnes de recherche et les relations à charger.
 */
abstract class CrudController extends Controller
{
    /** @var class-string<Model> */
    protected string $model;

    /** @var list<string> */
    protected array $recherche = [];

    /** @var list<string> */
    protected array $with = [];

    protected string $tri = 'id';

    abstract protected function regles(?Model $existant): array;

    /** Dernier ajustement des données validées avant enregistrement. */
    protected function preparer(array $donnees): array
    {
        return $donnees;
    }

    protected function requete(Request $request): Builder
    {
        return $this->model::query()->with($this->with);
    }

    public function index(Request $request): JsonResponse
    {
        $q = $this->requete($request);

        if (($terme = $request->query('q')) && $this->recherche) {
            $q->where(function ($w) use ($terme) {
                foreach ($this->recherche as $col) {
                    $w->orWhere($col, 'like', "%$terme%");
                }
            });
        }

        $page = $q->orderBy($this->tri)->paginate(min((int) $request->query('per_page', 50), 500));

        return response()->json([
            'data' => $page->items(),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json($this->model::with($this->with)->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $objet = $this->model::create($this->preparer($request->validate($this->regles(null))));

        return response()->json($objet->load($this->with), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $objet = $this->model::findOrFail($id);
        $objet->update($this->preparer($request->validate($this->regles($objet))));

        return response()->json($objet->load($this->with));
    }

    public function destroy(int $id): JsonResponse
    {
        $this->model::findOrFail($id)->delete();

        return response()->json(null, 204);
    }
}

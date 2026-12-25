<?php

namespace App\Http\Controllers\Housekeeping;

use App\Http\Controllers\CrudController;
use App\Models\Housekeeping\AgentMenage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AgentMenageController extends CrudController
{
    protected string $model = AgentMenage::class;

    protected array $recherche = ['nom', 'prenom', 'telephone'];

    protected string $tri = 'nom';

    /** Avec la charge du jour : chambres en cours et chambres faites aujourd'hui. */
    protected function requete(Request $request): Builder
    {
        return parent::requete($request)
            ->when($request->boolean('actifs'), fn ($q) => $q->where('actif', true))
            ->withCount([
                'taches as en_cours' => fn ($q) => $q->whereIn('statut', ['ATTRIBUEE', 'A_CONTROLER']),
                'taches as faites_aujourdhui' => fn ($q) => $q->where('statut', 'CONTROLEE')->whereDate('controlee_le', today()),
            ]);
    }

    protected function regles(?Model $existant): array
    {
        return [
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'actif' => ['sometimes', 'boolean'],
        ];
    }
}

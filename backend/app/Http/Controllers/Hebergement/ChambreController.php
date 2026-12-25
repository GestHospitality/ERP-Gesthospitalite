<?php

namespace App\Http\Controllers\Hebergement;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\CrudController;
use App\Models\Hebergement\Chambre;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChambreController extends CrudController
{
    protected string $model = Chambre::class;

    protected array $recherche = ['numero'];

    protected array $with = ['type'];

    protected string $tri = 'numero';

    protected function requete(Request $request): Builder
    {
        return parent::requete($request)->when($request->query('etat'), fn ($q, $e) => $q->whereIn('etat', explode(',', $e)));
    }

    protected function regles(?Model $existant): array
    {
        if ($existant && request()->has('etat') && request('etat') !== $existant->etat
            && ! in_array($existant->etat, ['DISPONIBLE', 'HORS_SERVICE'], true)) {
            throw new BusinessRuleException('RG-M1-07', "La chambre {$existant->numero} est {$existant->etat} : son état suit le séjour et le ménage.");
        }

        return [
            'numero' => ['required', 'string', 'max:10', Rule::unique('chambres')->ignore($existant)],
            'etage' => ['required', 'integer', 'min:0', 'max:50'],
            'type_id' => ['required', 'exists:types_chambre,id'],
            'etat' => ['sometimes', 'in:DISPONIBLE,HORS_SERVICE'],
        ];
    }
}

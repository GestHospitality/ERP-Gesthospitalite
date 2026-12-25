<?php

namespace App\Http\Controllers\Hebergement;

use App\Http\Controllers\CrudController;
use App\Models\Hebergement\Client;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientController extends CrudController
{
    protected string $model = Client::class;

    protected array $recherche = ['nom', 'prenom', 'telephone', 'email', 'piece_identite'];

    protected string $tri = 'nom';

    protected function requete(Request $request): Builder
    {
        return parent::requete($request)->withCount('reservations');
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(Client::with(['reservations' => fn ($q) => $q->with('chambre:id,numero', 'facture:id,reservation_id,numero,total_ttc,statut')->latest('date_arrivee')])->findOrFail($id));
    }

    protected function regles(?Model $existant): array
    {
        return [
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['nullable', 'string', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'piece_identite' => ['nullable', 'string', 'max:30'],
            'nationalite' => ['nullable', 'string', 'max:60'],
            'adresse' => ['nullable', 'string', 'max:255'],
        ];
    }
}

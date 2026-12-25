<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Parametre;
use App\Models\Admin\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Paramètres de l'hôtel (prix des options, TVA, nom de l'hôtel) et liste des rôles. */
class ParametreController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => Parametre::orderBy('libelle')->get()]);
    }

    public function update(Request $request, string $cle): JsonResponse
    {
        $parametre = Parametre::findOrFail($cle);
        $regle = $parametre->type === 'TEXTE' ? ['required', 'string', 'max:255'] : ['required', 'numeric', 'min:0'];
        $parametre->update($request->validate(['valeur' => $regle]));

        return response()->json($parametre);
    }

    public function roles(): JsonResponse
    {
        return response()->json(['data' => Role::orderBy('libelle')->get()]);
    }
}

<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock\CommandeAchat;
use App\Services\Stock\AchatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommandeAchatController extends Controller
{
    public function __construct(private readonly AchatService $achats) {}

    public function index(Request $request): JsonResponse
    {
        $page = CommandeAchat::with('fournisseur:id,nom')->withCount('lignes')
            ->when($request->query('statut'), fn ($q, $s) => $q->where('statut', $s))
            ->latest('id')->paginate(50);

        return response()->json([
            'data' => $page->items(),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function show(CommandeAchat $commande): JsonResponse
    {
        return response()->json($commande->load('lignes.produit:id,code,libelle,unite', 'fournisseur'));
    }

    public function store(Request $request): JsonResponse
    {
        $d = $request->validate([
            'fournisseur_id' => ['required', 'exists:fournisseurs,id'],
            'date_livraison_prevue' => ['nullable', 'date'],
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.produit_id' => ['required', 'exists:produits,id'],
            'lignes.*.quantite' => ['required', 'numeric', 'gt:0'],
            'lignes.*.prix_unitaire_ht' => ['required', 'numeric', 'min:0'],
        ]);
        $lignes = $d['lignes'];
        unset($d['lignes']);

        return response()->json($this->achats->creer($d, $lignes), 201);
    }

    public function envoyer(CommandeAchat $commande): JsonResponse
    {
        return response()->json($this->achats->envoyer($commande));
    }

    public function recevoir(Request $request, CommandeAchat $commande): JsonResponse
    {
        $d = $request->validate(['quantites' => ['sometimes', 'array'], 'quantites.*' => ['numeric', 'min:0']]);

        return response()->json($this->achats->recevoir($commande, $d['quantites'] ?? []));
    }

    public function annuler(CommandeAchat $commande): JsonResponse
    {
        return response()->json($this->achats->annuler($commande));
    }
}

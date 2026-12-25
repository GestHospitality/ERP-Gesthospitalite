<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock\MouvementStock;
use App\Models\Stock\Produit;
use App\Services\Stock\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    public function mouvements(Request $request): JsonResponse
    {
        $page = MouvementStock::with('produit:id,libelle,unite', 'tacheMenage:id,numero,chambre_id', 'tacheMenage.chambre:id,numero')
            ->when($request->query('produit_id'), fn ($q, $p) => $q->where('produit_id', $p))
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->latest('id')
            ->paginate(min((int) $request->query('per_page', 50), 200));

        return response()->json([
            'data' => $page->items(),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function perte(Request $request): JsonResponse
    {
        $d = $request->validate([
            'produit_id' => ['required', 'exists:produits,id'],
            'quantite' => ['required', 'numeric', 'gt:0'],
            'motif' => ['required', 'in:CASSE,PERIME,VOL,AUTRE'],
            'commentaire' => ['nullable', 'string', 'max:200'],
        ]);
        $motif = trim($d['motif'].' '.($d['commentaire'] ?? ''));
        $r = DB::transaction(fn () => $this->stock->perte($d['produit_id'], $this->dec($d['quantite']), $motif));

        return response()->json($r, 201);
    }

    /** Inventaire ou entrée hors commande, au prix donné. */
    public function entree(Request $request): JsonResponse
    {
        $d = $request->validate([
            'produit_id' => ['required', 'exists:produits,id'],
            'quantite' => ['required', 'numeric', 'gt:0'],
            'prix_unitaire' => ['required', 'numeric', 'min:0'],
        ]);
        $m = DB::transaction(fn () => $this->stock->entrer($d['produit_id'], $this->dec($d['quantite']), $this->dec($d['prix_unitaire']), 'INVENTAIRE'));

        return response()->json($m, 201);
    }

    /** Produits au seuil minimum : base d'une commande fournisseur. */
    public function aCommander(): JsonResponse
    {
        $data = Produit::where('actif', true)->where('seuil_alerte', '>', 0)->whereColumn('quantite', '<=', 'seuil_alerte')
            ->orderBy('libelle')->get()
            ->map(fn ($p) => [
                'produit' => $p->only('id', 'code', 'libelle', 'unite'),
                'quantite' => (string) $p->quantite,
                'seuil' => (string) $p->seuil_alerte,
                'dernier_prix' => (string) $p->cump,
                'suggestion' => bcsub(bcmul((string) $p->seuil_alerte, '3', 4), (string) $p->quantite, 0),
            ]);

        return response()->json(['data' => $data, 'meta' => ['total' => $data->count()]]);
    }

    private function dec(mixed $v): string
    {
        return number_format((float) $v, 4, '.', '');
    }
}

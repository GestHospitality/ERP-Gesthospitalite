<?php

namespace App\Http\Controllers\Facturation;

use App\Http\Controllers\Controller;
use App\Models\Facturation\Facture;
use App\Models\Facturation\Paiement;
use App\Services\Facturation\FacturationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FactureController extends Controller
{
    public function __construct(private readonly FacturationService $facturation) {}

    public function index(Request $request): JsonResponse
    {
        $page = Facture::with('paiements:id,facture_id,mode,montant', 'reservation:id,numero,chambre_id,statut', 'reservation.chambre:id,numero')
            ->when($request->query('statut'), fn ($q, $s) => $q->where('statut', $s))
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('client', 'like', "%$t%")->orWhere('numero', 'like', "%$t%")))
            ->latest('id')->paginate(min((int) $request->query('per_page', 50), 200));

        return response()->json([
            'data' => $page->items(),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function show(Facture $facture): JsonResponse
    {
        $facture->load('lignes', 'paiements.caissier:id,name', 'reservation.chambre.type', 'reservation.client');

        return response()->json($facture->toArray() + ['reste_a_payer' => $facture->resteAPayer()]);
    }

    public function payer(Request $request, Facture $facture): JsonResponse
    {
        $d = $request->validate([
            'mode' => ['required', Rule::in(Paiement::MODES)],
            'montant' => ['nullable', 'numeric', 'gt:0'],
            'reference' => ['nullable', 'string', 'max:60'],
        ]);
        $montant = isset($d['montant']) ? number_format((float) $d['montant'], 2, '.', '') : null;

        return response()->json($this->facturation->payer($facture, $d['mode'], $montant, $d['reference'] ?? null));
    }

    /** Historique des règlements. */
    public function paiements(Request $request): JsonResponse
    {
        $page = Paiement::with('facture:id,numero,client', 'caissier:id,name')
            ->when($request->query('mode'), fn ($q, $m) => $q->where('mode', $m))
            ->latest('id')->paginate(min((int) $request->query('per_page', 100), 300));

        return response()->json([
            'data' => $page->items(),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total(),
                'total_montant' => (string) Paiement::when($request->query('mode'), fn ($q, $m) => $q->where('mode', $m))->sum('montant')],
        ]);
    }
}

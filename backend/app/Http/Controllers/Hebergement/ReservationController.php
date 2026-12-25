<?php

namespace App\Http\Controllers\Hebergement;

use App\Http\Controllers\Controller;
use App\Models\Hebergement\Chambre;
use App\Models\Hebergement\Reservation;
use App\Services\Hebergement\HebergementService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(private readonly HebergementService $hebergement) {}

    public function index(Request $request): JsonResponse
    {
        $page = Reservation::with('client:id,nom,prenom', 'chambre:id,numero,etat', 'facture:id,reservation_id,numero,statut,total_ttc')
            ->when($request->query('statut'), fn ($q, $s) => $q->whereIn('statut', explode(',', $s)))
            ->when($request->query('arrivee'), fn ($q, $d) => $q->whereDate('date_arrivee', $d))
            ->when($request->query('q'), fn ($q, $t) => $q->whereHas('client', fn ($c) => $c->where('nom', 'like', "%$t%")->orWhere('prenom', 'like', "%$t%")))
            ->orderByDesc('date_arrivee')->paginate(min((int) $request->query('per_page', 100), 300));

        return response()->json([
            'data' => $page->items(),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    /** Planning des chambres sur une période (grille chambres × jours). */
    public function planning(Request $request): JsonResponse
    {
        $du = CarbonImmutable::parse($request->query('du', today()->toDateString()));
        $au = $du->addDays((int) $request->query('jours', 14));

        return response()->json([
            'du' => $du->toDateString(),
            'au' => $au->toDateString(),
            'chambres' => Chambre::with('type:id,code,libelle,categorie')->orderBy('numero')->get(),
            'reservations' => Reservation::with('client:id,nom,prenom')
                ->whereIn('statut', ['CONFIRMEE', 'EN_COURS', 'TERMINEE'])
                ->where('date_arrivee', '<', $au->toDateString())->where('date_depart', '>', $du->toDateString())
                ->get(),
        ]);
    }

    public function disponibles(Request $request): JsonResponse
    {
        $d = $request->validate(['du' => ['required', 'date'], 'au' => ['required', 'date', 'after:du']]);

        return response()->json(['data' => $this->hebergement->chambresLibres($d['du'], $d['au'])]);
    }

    public function show(Reservation $reservation): JsonResponse
    {
        $reservation->load('client', 'chambre.type', 'facture.lignes', 'facture.paiements');

        return response()->json($reservation->toArray() + ['nuits' => $reservation->nuits()]);
    }

    public function store(Request $request): JsonResponse
    {
        $d = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'chambre_id' => ['required', 'exists:chambres,id'],
            'date_arrivee' => ['required', 'date'],
            'date_depart' => ['required', 'date'],
            'adultes' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'enfants' => ['sometimes', 'integer', 'min:0', 'max:10'],
            'petit_dejeuner' => ['sometimes', 'boolean'],
            'dejeuner' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json($this->hebergement->reserver($d), 201);
    }

    public function arrivee(Reservation $reservation): JsonResponse
    {
        return response()->json($this->hebergement->arrivee($reservation));
    }

    public function facturer(Reservation $reservation): JsonResponse
    {
        return response()->json($this->hebergement->facturer($reservation), 201);
    }

    public function cloturer(Reservation $reservation): JsonResponse
    {
        return response()->json($this->hebergement->cloturer($reservation));
    }

    public function annuler(Reservation $reservation): JsonResponse
    {
        return response()->json($this->hebergement->annuler($reservation));
    }
}

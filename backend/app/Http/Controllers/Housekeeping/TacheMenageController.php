<?php

namespace App\Http\Controllers\Housekeeping;

use App\Http\Controllers\Controller;
use App\Models\Hebergement\Chambre;
use App\Models\Hebergement\Reservation;
use App\Models\Housekeeping\TacheMenage;
use App\Services\Housekeeping\HousekeepingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TacheMenageController extends Controller
{
    public function __construct(private readonly HousekeepingService $housekeeping) {}

    /** Tableau du housekeeping : tâches ouvertes, contrôlées du jour, état des chambres, arrivées attendues. */
    public function tableau(): JsonResponse
    {
        $ouvertes = TacheMenage::with('chambre.type:id,code,libelle,categorie', 'agent:id,nom,prenom', 'reservation:id,numero')
            ->where('statut', '!=', 'CONTROLEE')->orderBy('created_at')->get();

        // Chambres attendues aujourd'hui : à préparer en priorité
        $arrivees = Reservation::where('statut', 'CONFIRMEE')->whereDate('date_arrivee', '<=', today())->pluck('chambre_id');

        return response()->json([
            'taches' => $ouvertes->map(fn ($t) => $t->toArray() + ['arrivee_attendue' => $arrivees->contains($t->chambre_id)]),
            'controlees_aujourdhui' => TacheMenage::with('chambre:id,numero', 'agent:id,nom,prenom')
                ->where('statut', 'CONTROLEE')->whereDate('controlee_le', today())->latest('controlee_le')->get(),
            'etats' => Chambre::selectRaw('etat, COUNT(*) as nombre')->groupBy('etat')->pluck('nombre', 'etat'),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $page = TacheMenage::with('chambre:id,numero', 'agent:id,nom,prenom', 'controleur:id,name')
            ->withCount('consommations')
            ->when($request->query('statut'), fn ($q, $s) => $q->whereIn('statut', explode(',', $s)))
            ->when($request->query('agent_id'), fn ($q, $a) => $q->where('agent_id', $a))
            ->latest('id')->paginate(min((int) $request->query('per_page', 100), 300));

        return response()->json([
            'data' => $page->items(),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function show(TacheMenage $tache): JsonResponse
    {
        $tache->load('chambre.type', 'agent', 'reservation.client:id,nom,prenom', 'controleur:id,name', 'consommations.produit:id,libelle,unite');

        return response()->json($tache->toArray() + ['kit' => $this->housekeeping->kit($tache->chambre)]);
    }

    public function store(Request $request): JsonResponse
    {
        $d = $request->validate(['chambre_id' => ['required', 'exists:chambres,id'], 'motif' => ['required', 'string', 'max:100']]);

        return response()->json($this->housekeeping->creer($d['chambre_id'], $d['motif']), 201);
    }

    public function attribuer(Request $request, TacheMenage $tache): JsonResponse
    {
        $d = $request->validate(['agent_id' => ['required', 'exists:agents_menage,id']]);

        return response()->json($this->housekeeping->attribuer($tache, $d['agent_id']));
    }

    public function terminer(TacheMenage $tache): JsonResponse
    {
        return response()->json($this->housekeeping->terminer($tache));
    }

    public function controler(Request $request, TacheMenage $tache): JsonResponse
    {
        $d = $request->validate([
            'conforme' => ['required', 'boolean'],
            'produits' => ['sometimes', 'array'],
            'produits.*' => ['numeric', 'min:0'],
            'remarque' => ['nullable', 'string', 'max:255', 'required_if:conforme,false'],
        ]);

        return response()->json($this->housekeeping->controler($tache, $d['conforme'], $d['produits'] ?? [], $d['remarque'] ?? null));
    }
}

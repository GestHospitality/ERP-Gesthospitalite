<?php

namespace App\Http\Controllers;

use App\Models\Facturation\Facture;
use App\Models\Facturation\Paiement;
use App\Models\Hebergement\Chambre;
use App\Models\Hebergement\Reservation;
use App\Models\Housekeeping\TacheMenage;
use App\Models\Stock\Produit;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Indicateurs du directeur : occupation, chiffre d'affaires, encaissements, housekeeping, stock. */
class TableauDeBordController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $au = CarbonImmutable::parse($request->query('au', today()->toDateString()));
        $du = CarbonImmutable::parse($request->query('du', $au->subDays(13)->toDateString()));
        $periode = [$du->startOfDay(), $au->endOfDay()];

        $nbChambres = Chambre::where('etat', '!=', 'HORS_SERVICE')->count();
        $occupees = Reservation::where('statut', 'EN_COURS')->count();
        $factures = Facture::whereBetween('created_at', $periode);

        // Nuits vendues sur la période (séjours facturés) pour le prix moyen par nuit
        $nuits = (int) DB::table('lignes_facture')->join('factures', 'factures.id', '=', 'lignes_facture.facture_id')
            ->whereBetween('factures.created_at', $periode)->where('lignes_facture.libelle', 'like', 'Hébergement%')->sum('quantite');
        $caNuitees = (string) DB::table('lignes_facture')->join('factures', 'factures.id', '=', 'lignes_facture.facture_id')
            ->whereBetween('factures.created_at', $periode)->where('lignes_facture.libelle', 'like', 'Hébergement%')->sum('montant_ttc');
        $caOptions = (string) DB::table('lignes_facture')->join('factures', 'factures.id', '=', 'lignes_facture.facture_id')
            ->whereBetween('factures.created_at', $periode)->where('lignes_facture.libelle', 'like', 'Option%')->sum('montant_ttc');

        return response()->json([
            'du' => $du->toDateString(),
            'au' => $au->toDateString(),
            'occupation' => ['occupees' => $occupees, 'total' => $nbChambres, 'taux' => $nbChambres ? round(100 * $occupees / $nbChambres, 1) : 0],
            'ca_ttc' => (string) (clone $factures)->sum('total_ttc'),
            'ca_nuitees' => $caNuitees,
            'ca_options' => $caOptions,
            'prix_moyen_nuit' => $nuits ? bcdiv($caNuitees, (string) $nuits, 2) : '0',
            'nb_factures' => (clone $factures)->count(),
            'encaisse' => (string) Paiement::whereBetween('created_at', $periode)->sum('montant'),
            'a_encaisser' => (string) Facture::where('statut', 'A_PAYER')->get()->reduce(fn ($t, $f) => bcadd($t, $f->resteAPayer(), 2), '0'),
            'etats_chambres' => Chambre::selectRaw('etat, COUNT(*) as nombre')->groupBy('etat')->pluck('nombre', 'etat'),
            'menages' => [
                'a_attribuer' => TacheMenage::where('statut', 'A_ATTRIBUER')->count(),
                'en_cours' => TacheMenage::where('statut', 'ATTRIBUEE')->count(),
                'a_controler' => TacheMenage::where('statut', 'A_CONTROLER')->count(),
                'faits_periode' => TacheMenage::where('statut', 'CONTROLEE')->whereBetween('controlee_le', $periode)->count(),
            ],
            'arrivees_du_jour' => Reservation::with('client:id,nom,prenom', 'chambre:id,numero,etat')->where('statut', 'CONFIRMEE')->whereDate('date_arrivee', today())->get(),
            'departs_du_jour' => Reservation::with('client:id,nom,prenom', 'chambre:id,numero')->where('statut', 'EN_COURS')->whereDate('date_depart', '<=', today())->get(),
            'valeur_stock' => Produit::all()->reduce(fn ($t, $p) => bcadd($t, $p->valeur, 2), '0'),
            'conso_menage' => number_format((float) DB::table('mouvements_stock')->where('type', 'SORTIE_MENAGE')->whereBetween('created_at', $periode)->sum(DB::raw('quantite * cout_unitaire')), 2, '.', ''),
            'alertes_stock' => Produit::where('seuil_alerte', '>', 0)->whereColumn('quantite', '<=', 'seuil_alerte')->orderBy('libelle')->get(['id', 'libelle', 'unite', 'quantite', 'seuil_alerte']),
            'ventes_par_jour' => DB::table('factures')->selectRaw('DATE(created_at) as jour, SUM(total_ttc) as ttc')
                ->whereBetween('created_at', $periode)->groupBy('jour')->get(),
            'occupation_par_jour' => collect(range(0, $du->diffInDays($au)))->map(function ($i) use ($du) {
                $jour = $du->addDays($i)->toDateString();

                return ['jour' => $jour, 'chambres' => Reservation::whereIn('statut', ['EN_COURS', 'TERMINEE'])
                    ->where('date_arrivee', '<=', $jour)->where('date_depart', '>', $jour)->count()];
            }),
        ]);
    }
}

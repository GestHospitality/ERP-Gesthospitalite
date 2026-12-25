<?php

namespace App\Services\Facturation;

use App\Contracts\Facturation\FacturationService as FacturationContract;
use App\Exceptions\BusinessRuleException;
use App\Models\Admin\Parametre;
use App\Models\Facturation\Facture;
use App\Models\Hebergement\Reservation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * M4 Facturation et paiements : facture du séjour (nuitées + options), règlements.
 */
class FacturationService implements FacturationContract
{
    /** RG-M4-01 : la facture regroupe les nuitées et, le cas échéant, l'option petit-déjeuner et/ou déjeuner. */
    public function facturerSejour(Reservation $reservation): Facture
    {
        // RG-M4-02 : une seule facture par séjour
        if ($reservation->facture()->exists()) {
            throw new BusinessRuleException('RG-M4-02', "Le séjour {$reservation->numero} a déjà sa facture {$reservation->facture->numero}.");
        }

        $nuits = max(1, $reservation->nuits());
        $personnes = $reservation->personnes();
        $tva = Parametre::valeur('tva_hebergement', '10');
        $chambre = $reservation->chambre()->with('type')->first();

        $lignes = [[
            'libelle' => "Hébergement {$chambre->type->libelle} n° {$chambre->numero} ({$reservation->date_arrivee->format('d/m')} → {$reservation->date_depart->format('d/m')})",
            'quantite' => (string) $nuits,
            'prix_unitaire_ttc' => (string) $reservation->prix_nuit_ttc,
            'tva_taux' => $tva,
        ]];

        foreach (['petit_dejeuner' => 'Petit-déjeuner', 'dejeuner' => 'Déjeuner'] as $option => $libelle) {
            if ($reservation->$option) {
                $lignes[] = [
                    'libelle' => "Option $libelle ($personnes pers. × $nuits jour".($nuits > 1 ? 's' : '').')',
                    'quantite' => (string) ($personnes * $nuits),
                    'prix_unitaire_ttc' => (string) $reservation->{"prix_$option"},
                    'tva_taux' => $tva,
                ];
            }
        }

        return DB::transaction(function () use ($reservation, $lignes) {
            $facture = Facture::create([
                'reservation_id' => $reservation->id,
                'client' => trim($reservation->client->prenom.' '.$reservation->client->nom),
                'total_ht' => 0, 'total_tva' => 0, 'total_ttc' => 0,
                'user_id' => Auth::id(),
            ]);
            $facture->update(['numero' => sprintf('FAC-%06d', $facture->id)]);
            $ht = '0';
            $ttc = '0';

            foreach ($lignes as $l) {
                // Montants TTC ; le HT est extrait du TTC ligne par ligne, arrondi au centime
                $montantTtc = bcadd(bcmul($l['quantite'], $l['prix_unitaire_ttc'], 4), '0.005', 2);
                $montantHt = bcadd(bcdiv($montantTtc, bcadd('1', bcdiv($l['tva_taux'], '100', 6), 6), 6), '0.005', 2);
                $facture->lignes()->create($l + ['montant_ht' => $montantHt, 'montant_ttc' => $montantTtc]);
                $ht = bcadd($ht, $montantHt, 2);
                $ttc = bcadd($ttc, $montantTtc, 2);
            }

            $facture->update(['total_ht' => $ht, 'total_tva' => bcsub($ttc, $ht, 2), 'total_ttc' => $ttc]);

            return $facture->load('lignes', 'paiements');
        });
    }

    /** Paiement total ou partiel (RG-M4-03) ; la facture passe « Payée » quand le reste est nul. */
    public function payer(Facture $facture, string $mode, ?string $montant = null, ?string $reference = null): Facture
    {
        if ($facture->statut === 'PAYEE') {
            throw new BusinessRuleException('RG-M4-04', "La facture {$facture->numero} est déjà payée.");
        }

        $restant = $facture->resteAPayer();
        $montant ??= $restant;

        if (bccomp($montant, '0', 2) <= 0 || bccomp($montant, $restant, 2) > 0) {
            throw new BusinessRuleException('RG-M4-03', "Montant invalide : il reste $restant MAD à payer.", ['restant' => $restant]);
        }

        return DB::transaction(function () use ($facture, $mode, $montant, $restant, $reference) {
            $facture->paiements()->create(['mode' => $mode, 'montant' => $montant, 'reference' => $reference, 'user_id' => Auth::id()]);

            if (bccomp($montant, $restant, 2) === 0) {
                $facture->update(['statut' => 'PAYEE']);
            }

            return $facture->load('lignes', 'paiements');
        });
    }
}

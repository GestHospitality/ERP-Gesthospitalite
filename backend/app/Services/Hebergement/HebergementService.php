<?php

namespace App\Services\Hebergement;

use App\Contracts\Facturation\FacturationService;
use App\Contracts\Housekeeping\HousekeepingService;
use App\Exceptions\BusinessRuleException;
use App\Models\Admin\Parametre;
use App\Models\Facturation\Facture;
use App\Models\Hebergement\Chambre;
use App\Models\Hebergement\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * M1 Clients et réservations : réservation avec option petit-déjeuner / déjeuner, arrivée, départ.
 */
class HebergementService
{
    public function __construct(
        private readonly FacturationService $facturation,
        private readonly HousekeepingService $housekeeping,
    ) {}

    /** RG-M1-01 dates, RG-M1-03 capacité, RG-M1-02 disponibilité vérifiée avant confirmation. */
    public function reserver(array $donnees): Reservation
    {
        $arrivee = CarbonImmutable::parse($donnees['date_arrivee']);
        $depart = CarbonImmutable::parse($donnees['date_depart']);

        if ($depart->lessThanOrEqualTo($arrivee)) {
            throw new BusinessRuleException('RG-M1-01', 'La date de départ doit être après la date d\'arrivée.');
        }

        $chambre = Chambre::with('type')->findOrFail($donnees['chambre_id']);

        if ($chambre->etat === 'HORS_SERVICE') {
            throw new BusinessRuleException('RG-M1-02', "La chambre {$chambre->numero} est hors service.");
        }

        $personnes = ($donnees['adultes'] ?? 1) + ($donnees['enfants'] ?? 0);

        if ($personnes > $chambre->type->capacite) {
            throw new BusinessRuleException('RG-M1-03', "La chambre {$chambre->numero} accueille {$chambre->type->capacite} personnes au plus.");
        }

        return DB::transaction(function () use ($donnees, $chambre, $arrivee, $depart) {
            // Verrou sur la chambre : deux réceptionnistes ne peuvent pas confirmer la même période en même temps
            Chambre::whereKey($chambre->id)->lockForUpdate()->first();
            $this->verifierDisponible($chambre->id, $arrivee, $depart);

            $resa = Reservation::create($donnees + [
                'prix_nuit_ttc' => $chambre->type->prix_nuit_ttc,
                'prix_petit_dejeuner' => Parametre::valeur('prix_petit_dejeuner'),
                'prix_dejeuner' => Parametre::valeur('prix_dejeuner'),
                'user_id' => Auth::id(),
            ]);
            $resa->update(['numero' => sprintf('RES-%06d', $resa->id)]);

            return $resa->load('client', 'chambre.type');
        });
    }

    public function verifierDisponible(int $chambreId, CarbonImmutable $arrivee, CarbonImmutable $depart, ?int $sauf = null): void
    {
        $conflit = Reservation::where('chambre_id', $chambreId)
            ->whereIn('statut', ['CONFIRMEE', 'EN_COURS'])
            ->when($sauf, fn ($q) => $q->where('id', '!=', $sauf))
            ->where('date_arrivee', '<', $depart->toDateString())
            ->where('date_depart', '>', $arrivee->toDateString())
            ->first();

        if ($conflit) {
            throw new BusinessRuleException('RG-M1-02', 'Chambre déjà réservée sur cette période.', [
                'reservation' => $conflit->numero,
                'du' => $conflit->date_arrivee->toDateString(),
                'au' => $conflit->date_depart->toDateString(),
            ]);
        }
    }

    /** Chambres libres sur une période (hors service exclues). */
    public function chambresLibres(string $du, string $au): Collection
    {
        $prises = Reservation::whereIn('statut', ['CONFIRMEE', 'EN_COURS'])
            ->where('date_arrivee', '<', $au)->where('date_depart', '>', $du)
            ->pluck('chambre_id');

        return Chambre::with('type')->whereNotIn('id', $prises)->where('etat', '!=', 'HORS_SERVICE')->orderBy('numero')->get();
    }

    /** RG-M1-04 : arrivée à la date prévue, et seulement si la chambre est « Disponible » (ménage contrôlé). */
    public function arrivee(Reservation $resa): Reservation
    {
        $this->exigerStatut($resa, 'CONFIRMEE', 'enregistrer l\'arrivée');

        if ($resa->date_arrivee->isAfter(today())) {
            throw new BusinessRuleException('RG-M1-04', 'Arrivée prévue le '.$resa->date_arrivee->format('d/m/Y').'.');
        }
        if ($resa->chambre->etat !== 'DISPONIBLE') {
            throw new BusinessRuleException('RG-M1-04', "La chambre {$resa->chambre->numero} n'est pas prête : elle doit être contrôlée et remise « Disponible » par la gouvernante générale.",
                ['etat' => $resa->chambre->etat]);
        }

        DB::transaction(function () use ($resa) {
            $resa->update(['statut' => 'EN_COURS', 'arrivee_le' => now()]);
            $resa->chambre->update(['etat' => 'OCCUPEE']);
        });

        return $resa->load('client', 'chambre.type');
    }

    /** Départ, étape 1 : la facture du séjour est préparée (départ anticipé : seules les nuits passées). */
    public function facturer(Reservation $resa): Facture
    {
        $this->exigerStatut($resa, 'EN_COURS', 'préparer la facture');

        return DB::transaction(function () use ($resa) {
            if (! $resa->facture()->exists() && today()->lt($resa->date_depart)) {
                $resa->update(['date_depart' => today()->max($resa->date_arrivee->copy()->addDay())]);
            }

            return $this->facturation->facturerSejour($resa->fresh());
        });
    }

    /**
     * Départ, étape 2 : le séjour est clôturé une fois la facture payée (RG-M1-06) ;
     * la chambre passe « À nettoyer » et part au housekeeping (I-02).
     */
    public function cloturer(Reservation $resa): Reservation
    {
        $this->exigerStatut($resa, 'EN_COURS', 'clôturer le séjour');
        $facture = $resa->facture;

        if (! $facture || $facture->statut !== 'PAYEE') {
            throw new BusinessRuleException('RG-M1-06', $facture
                ? "La facture {$facture->numero} n'est pas réglée : il reste {$facture->resteAPayer()} MAD."
                : 'Préparez d\'abord la facture du séjour.');
        }

        DB::transaction(function () use ($resa) {
            $resa->update(['statut' => 'TERMINEE', 'depart_le' => now()]);
            $this->housekeeping->chambreLiberee($resa->chambre_id, $resa->id);
        });

        return $resa->load('client', 'chambre.type', 'facture');
    }

    public function annuler(Reservation $resa): Reservation
    {
        $this->exigerStatut($resa, 'CONFIRMEE', 'annuler');
        $resa->update(['statut' => 'ANNULEE']);

        return $resa;
    }

    private function exigerStatut(Reservation $resa, string $statut, string $action): void
    {
        if ($resa->statut !== $statut) {
            throw new BusinessRuleException('RG-M1-05', "Impossible d'$action : la réservation {$resa->numero} est {$resa->statut}.");
        }
    }
}

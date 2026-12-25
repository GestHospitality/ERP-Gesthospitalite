<?php

namespace App\Services\Housekeeping;

use App\Contracts\Housekeeping\HousekeepingService as HousekeepingContract;
use App\Contracts\Stock\StockService;
use App\Exceptions\BusinessRuleException;
use App\Models\Hebergement\Chambre;
use App\Models\Housekeeping\AgentMenage;
use App\Models\Housekeeping\TacheMenage;
use App\Models\Stock\Produit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * M2 Housekeeping : la chambre libérée passe « À nettoyer », la gouvernante générale l'attribue
 * à un agent de ménage, la contrôle, puis la remet « Disponible ». Les produits utilisés sortent du stock (M3).
 */
class HousekeepingService implements HousekeepingContract
{
    public function __construct(private readonly StockService $stock) {}

    /** I-02 : appelé par M1 à la clôture du séjour. */
    public function chambreLiberee(int $chambreId, ?int $reservationId, string $motif = 'Départ du client'): TacheMenage
    {
        return $this->ouvrir(Chambre::findOrFail($chambreId), $motif, $reservationId);
    }

    /** Ménage demandé à la main (remise en service, ménage supplémentaire…). */
    public function creer(int $chambreId, string $motif): TacheMenage
    {
        $chambre = Chambre::findOrFail($chambreId);

        if ($chambre->etat === 'OCCUPEE') {
            throw new BusinessRuleException('RG-M2-02', "La chambre {$chambre->numero} est occupée par un client.");
        }

        return $this->ouvrir($chambre, $motif);
    }

    /** RG-M2-03 : seul un agent actif peut recevoir une chambre ; réattribution possible tant que le ménage n'est pas fini. */
    public function attribuer(TacheMenage $tache, int $agentId): TacheMenage
    {
        $this->exigerStatut($tache, ['A_ATTRIBUER', 'ATTRIBUEE'], 'attribuer');
        $agent = AgentMenage::findOrFail($agentId);

        if (! $agent->actif) {
            throw new BusinessRuleException('RG-M2-03', "{$agent->prenom} {$agent->nom} n'est plus actif.");
        }

        DB::transaction(function () use ($tache, $agent) {
            $tache->update(['agent_id' => $agent->id, 'statut' => 'ATTRIBUEE', 'attribuee_le' => now()]);
            $tache->chambre->update(['etat' => 'EN_NETTOYAGE']);
        });

        return $this->charger($tache);
    }

    /** L'agent a fini : la chambre attend le contrôle de la gouvernante générale. */
    public function terminer(TacheMenage $tache): TacheMenage
    {
        $this->exigerStatut($tache, ['ATTRIBUEE'], 'déclarer le ménage terminé');

        DB::transaction(function () use ($tache) {
            $tache->update(['statut' => 'A_CONTROLER', 'terminee_le' => now()]);
            $tache->chambre->update(['etat' => 'A_CONTROLER']);
        });

        return $this->charger($tache);
    }

    /**
     * Contrôle (RG-M2-04). Conforme : les produits utilisés sortent du stock et la chambre redevient « Disponible ».
     * Non conforme : le ménage est à refaire par l'agent.
     *
     * @param  array<int, string|float>  $produits  produit_id => quantité utilisée
     */
    public function controler(TacheMenage $tache, bool $conforme, array $produits = [], ?string $remarque = null): TacheMenage
    {
        $this->exigerStatut($tache, ['A_CONTROLER'], 'contrôler');

        DB::transaction(function () use ($tache, $conforme, $produits, $remarque) {
            if (! $conforme) {
                $tache->update(['statut' => 'ATTRIBUEE', 'nb_refus' => $tache->nb_refus + 1, 'remarque' => $remarque, 'terminee_le' => null]);
                $tache->chambre->update(['etat' => 'EN_NETTOYAGE']);

                return;
            }

            foreach ($produits as $produitId => $quantite) {
                $quantite = number_format((float) $quantite, 4, '.', '');
                if (bccomp($quantite, '0', 4) > 0) {
                    $this->stock->sortir((int) $produitId, $quantite, $tache->numero, 'SORTIE_MENAGE', "Chambre {$tache->chambre->numero}", $tache->id);
                }
            }

            $tache->update(['statut' => 'CONTROLEE', 'controlee_le' => now(), 'controleur_id' => Auth::id(), 'remarque' => $remarque]);
            $tache->chambre->update(['etat' => 'DISPONIBLE']);
        });

        return $this->charger($tache);
    }

    /** Produits utilisés d'habitude pour une chambre (doublés pour une suite), proposés au contrôle. */
    public function kit(Chambre $chambre): Collection
    {
        $facteur = $chambre->type->categorie === 'SUITE' ? '2' : '1';

        return Produit::where('actif', true)->where('quantite_par_menage', '>', 0)->orderBy('libelle')->get()
            ->map(fn ($p) => [
                'produit_id' => $p->id,
                'libelle' => $p->libelle,
                'unite' => $p->unite,
                'quantite' => bcmul((string) $p->quantite_par_menage, $facteur, 4),
                'disponible' => (string) $p->quantite,
            ]);
    }

    private function ouvrir(Chambre $chambre, string $motif, ?int $reservationId = null): TacheMenage
    {
        // RG-M2-01 : une seule tâche ouverte par chambre
        if ($chambre->taches()->where('statut', '!=', 'CONTROLEE')->exists()) {
            throw new BusinessRuleException('RG-M2-01', "La chambre {$chambre->numero} a déjà un ménage en cours.");
        }

        return DB::transaction(function () use ($chambre, $motif, $reservationId) {
            $tache = TacheMenage::create(['chambre_id' => $chambre->id, 'reservation_id' => $reservationId, 'date' => today(), 'motif' => $motif]);
            $tache->update(['numero' => sprintf('TM-%06d', $tache->id)]);
            $chambre->update(['etat' => 'A_NETTOYER']);

            return $this->charger($tache);
        });
    }

    private function charger(TacheMenage $tache): TacheMenage
    {
        return $tache->fresh(['chambre.type', 'agent', 'consommations.produit:id,libelle,unite']);
    }

    private function exigerStatut(TacheMenage $tache, array $statuts, string $action): void
    {
        if (! in_array($tache->statut, $statuts, true)) {
            throw new BusinessRuleException('RG-M2-05', "Impossible de $action : la tâche {$tache->numero} est {$tache->statut}.");
        }
    }
}

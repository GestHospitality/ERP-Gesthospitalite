<?php

namespace App\Services\Stock;

use App\Exceptions\BusinessRuleException;
use App\Models\Stock\CommandeAchat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * M3 Approvisionnement : commande fournisseur → envoi → réception (entrée en stock au CUMP).
 */
class AchatService
{
    public function __construct(private readonly StockService $stock) {}

    /** @param list<array{produit_id: int, quantite: string|float, prix_unitaire_ht: string|float}> $lignes */
    public function creer(array $entete, array $lignes): CommandeAchat
    {
        if ($lignes === []) {
            throw new BusinessRuleException('RG-M3-06', 'Une commande doit avoir au moins une ligne.');
        }

        return DB::transaction(function () use ($entete, $lignes) {
            $commande = CommandeAchat::create($entete + ['date_commande' => now()->toDateString(), 'user_id' => Auth::id()]);
            $commande->update(['numero' => sprintf('ACH-%06d', $commande->id)]);
            $commande->lignes()->createMany($lignes);
            $total = '0';
            foreach ($commande->lignes()->get() as $l) {
                $total = bcadd($total, bcmul((string) $l->quantite, (string) $l->prix_unitaire_ht, 8), 8);
            }
            $commande->update(['total_ht' => bcadd($total, '0.005', 2)]);

            return $commande->load('lignes.produit', 'fournisseur');
        });
    }

    public function envoyer(CommandeAchat $commande): CommandeAchat
    {
        $this->exigerStatut($commande, ['BROUILLON']);
        $commande->update(['statut' => 'ENVOYEE']);

        return $commande;
    }

    /**
     * Réception : les quantités reçues sont ajoutées au stock, au prix d'achat (RG-M3-03).
     *
     * @param  array<int, string|float>  $quantitesRecues  ligne_id => quantité (par défaut : quantité commandée)
     */
    public function recevoir(CommandeAchat $commande, array $quantitesRecues = []): CommandeAchat
    {
        $this->exigerStatut($commande, ['BROUILLON', 'ENVOYEE']);

        return DB::transaction(function () use ($commande, $quantitesRecues) {
            foreach ($commande->lignes as $ligne) {
                $recue = (string) ($quantitesRecues[$ligne->id] ?? $ligne->quantite);
                $ligne->update(['quantite_recue' => $recue]);

                if (bccomp($recue, '0', 4) > 0) {
                    $this->stock->entrer($ligne->produit_id, $recue, (string) $ligne->prix_unitaire_ht, $commande->numero);
                }
            }

            $commande->update(['statut' => 'RECUE', 'recue_le' => now()]);

            return $commande->load('lignes.produit', 'fournisseur');
        });
    }

    public function annuler(CommandeAchat $commande): CommandeAchat
    {
        $this->exigerStatut($commande, ['BROUILLON', 'ENVOYEE']);
        $commande->update(['statut' => 'ANNULEE']);

        return $commande;
    }

    private function exigerStatut(CommandeAchat $commande, array $statuts): void
    {
        if (! in_array($commande->statut, $statuts, true)) {
            throw new BusinessRuleException('RG-M3-07', "Action impossible : la commande {$commande->numero} est {$commande->statut}.");
        }
    }
}

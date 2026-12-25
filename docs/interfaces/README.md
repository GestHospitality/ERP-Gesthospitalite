# Interfaces inter-modules

Un module n'écrit jamais dans les tables d'un autre : il appelle l'interface PHP de ce module (`app/Contracts/<Module>/`),
branchée sur son Service dans `app/Providers/ModulesServiceProvider.php`.

| Fiche | Sens | Interface PHP | Méthode | Erreur |
|---|---|---|---|---|
| I-01 | M2 → M3 | `Contracts\Stock\StockService` | `sortir(produitId, quantite, origine, type, motif, tacheId)` : sortie des produits utilisés au ménage, au CUMP | RG-M3-02 stock insuffisant + rollback |
| I-02 | M1 → M2 | `Contracts\Housekeeping\HousekeepingService` | `chambreLiberee(chambreId, reservationId)` : à la clôture du séjour, la chambre passe « À nettoyer » et une tâche est créée | RG-M2-01 une seule tâche ouverte par chambre |
| I-03 | M1 → M4 | `Contracts\Facturation\FacturationService` | `facturerSejour(reservation)` : facture hébergement + options repas | RG-M4-02 une seule facture par séjour |

Les quantités et montants passent en chaînes décimales (`"0.3500"`), calculés avec `bcmath`, jamais en `float`.
L'appelant ouvre la transaction (`DB::transaction`) ; une exception annule tout ce qui a déjà été écrit.

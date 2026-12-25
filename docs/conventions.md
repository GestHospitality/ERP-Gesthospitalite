# Conventions de développement – Guest Hospitality

Document de référence de l'Expert technique. Toute PR doit les respecter ; le relecteur vérifie la check-list en bas de page.

## 1. Architecture

- **backend/** : API REST Laravel 13 (PHP 8.6), JSON uniquement, préfixe `/api`.
- **frontend/** : React + Vite. Un seul client HTTP : `src/api/client.js` (Axios).
- **MySQL 8** : une base locale par développeur (`ghr_dev`), une base centrale hébergée modifiée uniquement par migrations fusionnées sur `develop`.
- Couches côté Laravel : `Route → Controller (mince) → Service (règles de gestion) → Model (Eloquent)`.

## 2. Arborescence par module

| Module | Code | Backend | Frontend | Routes |
|---|---|---|---|---|
| M0 Référentiel et administration | `Admin` | `app/**/Admin/` | `src/modules/referentiels.jsx` | `routes/api/referentiel.php` |
| M1 Clients et réservations | `Hebergement` | `app/**/Hebergement/` | `src/modules/hebergement/` | `routes/api/reservations.php` |
| M2 Gouvernante générale | `Housekeeping` | `app/**/Housekeeping/` | `src/modules/housekeeping/` | `routes/api/housekeeping.php` |
| M3 Stocks et approvisionnement | `Stock` | `app/**/Stock/` | `src/modules/stock/`, `src/modules/achats/` | `routes/api/stock.php` |
| M4 Facturation et paiements | `Facturation` | `app/**/Facturation/` | `src/modules/facturation/` | `routes/api/facturation.php` |

`app/**/` = `app/Http/Controllers/<Module>/`, `app/Services/<Module>/`, `app/Models/<Module>/`, `app/Http/Requests/<Module>/`.

## 3. Base de données

- Tables : `snake_case`, pluriel, sans préfixe, avec les noms de la démarche : `utilisateurs`, `roles`, `clients`, `chambres`, `reservations`, `taches_menage`, `agents_menage`, `produits`, `fournisseurs`, `mouvements_stock`, `factures`, `paiements` (et leurs tables de détail : `types_chambre`, `lignes_facture`, `commandes_achat`…).
- InnoDB, `utf8mb4_unicode_ci`, clés étrangères obligatoires.
- Argent : `DECIMAL(14,2)`. Quantités et CUMP : `DECIMAL(14,4)`. Jamais `FLOAT`.
- Dates stockées en UTC, affichées en `Africa/Casablanca`.
- Toute modification de schéma = une migration. Jamais de modification manuelle de la base centrale.

## 4. Règles de gestion et inter-modules

- Une règle de gestion vit **uniquement dans un Service**, jamais dans un contrôleur ni dans React.
- Violation d'une règle : `throw new BusinessRuleException('RG-M3-02', 'Stock insuffisant', [...])` → réponse 422.
- Un module **n'écrit jamais** dans les tables d'un autre module : il appelle le Service de ce module (fiche d'interface `docs/interfaces/I-xx.md`). L'appelant ouvre la transaction (`DB::transaction`).

## 5. Code

- PHP : PSR-12 (`./vendor/bin/pint` avant de committer). Nommage cohérent dans un module.
- React : composants en `PascalCase.jsx`, un dossier par module, appels API uniquement via `src/api/client.js`.
- Pas de secret dans le code : tout passe par `.env` (jamais commité).

## 6. Tests

- Chaque règle de gestion a au moins un test nommé avec son code : `test_RG_M1_04_arrivee_refusee_si_la_chambre_n_est_pas_disponible`.
- `php artisan test` doit passer avant toute PR.

## 7. Git et GitHub

- `main` = versions livrées ; `develop` = intégration. On ne pousse jamais directement dessus.
- Branche : `feature/<module>-<n°issue>-<sujet>` (ex. `feature/housekeeping-12-controle`), `fix/...`, `chore/...`, `docs/...`, créée depuis `develop`.
- Commits : Conventional Commits – `feat(housekeeping): ...`, `fix(reservations): ...`, `docs(api): ...`, `chore(setup): ...`.
- PR vers `develop`, moins de 400 lignes, description avec `Closes #n`, relue sous 24 h par le relecteur désigné, fusion en *squash*.

## 8. Check-list du relecteur

- [ ] La PR ferme une issue (`Closes #n`) et les tests passent.
- [ ] Dossiers, noms de tables et de branches conformes.
- [ ] Règle de gestion dans un Service, avec un test nommé d'après son code RG.
- [ ] Erreurs au format `{code, message, details}` (voir `docs/api/README.md`).
- [ ] Aucune écriture dans les tables d'un autre module.
- [ ] Aucun secret, aucun fichier `.env` commité.

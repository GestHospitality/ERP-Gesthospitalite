# Contrat d'API – Guest Hospitality (v0.2)

Ce contrat est la référence commune entre le front (React) et l'API (Laravel). Toute modification passe par une PR qui modifie ce fichier.

## 1. Règles générales

- URL de base : `/api` (en local, Vite redirige `/api` vers `http://127.0.0.1:8000`).
- Format : JSON, en-tête `Accept: application/json`.
- Noms : ressources au pluriel, en français, `kebab-case` dans l'URL, `snake_case` dans le JSON.
- Montants : nombres à 2 décimales ; dates ISO 8601 UTC (`2026-12-21T10:30:00Z`).
- Authentification : Laravel Sanctum, jeton `Authorization: Bearer <token>` (à brancher par le Resp. BDD & sécurité).

## 2. Réponses de succès

| Cas | Code HTTP | Corps |
|---|---|---|
| Lecture d'une ressource | 200 | l'objet |
| Liste | 200 | `{ "data": [...], "meta": { "page": 1, "per_page": 20, "total": 57 } }` |
| Création | 201 | l'objet créé |
| Action sans contenu | 204 | vide |

## 3. Format d'erreur commun

Toutes les erreurs de l'API ont **exactement** cette forme :

```json
{
  "code": "RG-M3-02",
  "message": "Stock insuffisant pour « Savon invité 30 g ».",
  "details": { "libelle": "Savon invité 30 g", "disponible": "1.0000", "demande": "2.0000", "manquant": "1.0000" }
}
```

| HTTP | `code` | Quand |
|---|---|---|
| 401 | `UNAUTHENTICATED` | pas connecté / jeton invalide |
| 403 | `FORBIDDEN` | rôle sans le droit nécessaire |
| 404 | `NOT_FOUND` | ressource ou route inexistante |
| 422 | `VALIDATION_ERROR` | champs invalides ; `details` = `{ "champ": ["message"] }` |
| 422 | `RG-Mx-yy` | violation d'une règle de gestion (`BusinessRuleException`) |
| 500 | `SERVER_ERROR` | erreur imprévue |
| 503 | `DB_UNAVAILABLE` | base de données injoignable (`/api/health`) |

Côté front, `src/api/client.js` transforme toute erreur en `{ status, code, message, details }` ; l'écran affiche `message`.

## 4. Rôles

`ADM` administrateur (passe partout) · `DIR` directeur · `REC` réceptionniste · `HSK` gouvernante générale · `MAG` magasinier · `CAI` caissier.

## 5. Points d'entrée

### Socle (ET)

| Méthode | URL | Rôles | Réponse |
|---|---|---|---|
| GET | `/api/health` | public | `{ "db": "ok" }` ou 503 |

### Authentification et direction

| Méthode | URL | Rôles | Description |
|---|---|---|---|
| POST | `/api/auth/login` | public | `{ token, user }` |
| GET | `/api/auth/moi` · POST `/api/auth/logout` | connecté | profil, déconnexion |
| GET | `/api/tableau-de-bord?du=&au=` | DIR | occupation, chiffre d'affaires, encaissements, ménage, stock |

### M0 Référentiel et administration (écriture : ADM)

`/api/utilisateurs`, `/api/types-chambre`, `/api/categories-produits` (CRUD), `GET /api/roles`, `GET /api/parametres`, `PUT /api/parametres/{cle}`.

### M1 Clients et réservations (écriture : REC)

| Méthode | URL | Description |
|---|---|---|
| CRUD | `/api/clients`, `/api/chambres` (chambres : ADM) | fiches clients, chambres |
| GET | `/api/reception/planning?du=&jours=` · `/api/reception/disponibles?du=&au=` | planning, chambres libres |
| POST | `/api/reservations` | réserver (`petit_dejeuner`, `dejeuner`) ; RG-M1-01 dates, RG-M1-02 chambre prise, RG-M1-03 capacité |
| POST | `/api/reservations/{id}/arrivee` | RG-M1-04 : chambre « Disponible » obligatoire |
| POST | `/api/reservations/{id}/facturer` | départ : prépare la facture (I-03) |
| POST | `/api/reservations/{id}/cloturer` | RG-M1-06 : facture payée ; chambre « À nettoyer » (I-02) |
| POST | `/api/reservations/{id}/annuler` | réservation confirmée seulement |

### M2 Gouvernante générale (écriture : HSK)

| Méthode | URL | Description |
|---|---|---|
| GET | `/api/housekeeping/tableau` | tâches ouvertes, chambres attendues aujourd'hui, états des chambres |
| CRUD | `/api/agents-menage` | agents de ménage (sans compte de connexion) |
| POST | `/api/taches-menage` | tâche manuelle (RG-M2-01, RG-M2-02) |
| POST | `/api/taches-menage/{id}/attribuer` | `{ agent_id }` ; RG-M2-03 agent actif |
| POST | `/api/taches-menage/{id}/terminer` | l'agent a fini : « À contrôler » |
| POST | `/api/taches-menage/{id}/controler` | `{ conforme, produits: {id: qté}, remarque }` ; conforme : sortie de stock (I-01) et chambre « Disponible » |

### M3 Stocks et approvisionnement (écriture : MAG)

`/api/produits`, `/api/fournisseurs` (CRUD) · `GET /api/stocks/mouvements` · `GET /api/stocks/a-commander` · `POST /api/stocks/pertes` (RG-M3-05) · `POST /api/stocks/entrees` · `/api/achats` + `/envoyer`, `/recevoir` (CUMP, RG-M3-03), `/annuler`.

### M4 Facturation et paiements (paiement : CAI)

`GET /api/factures?statut=` · `GET /api/factures/{id}` · `POST /api/factures/{id}/payer` `{ mode: ESPECES|CARTE|VIREMENT|CHEQUE, montant?, reference? }` (RG-M4-03, RG-M4-04) · `GET /api/paiements`.

## 6. Collection Bruno

Les requêtes de test sont dans `docs/api/bruno/` (une collection par module). Ouvrir le dossier avec Bruno, environnement `local` = `http://127.0.0.1:8000/api`.

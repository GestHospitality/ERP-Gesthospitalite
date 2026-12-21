# Contrat d'API – GestHospitalité Restauration (v0.1, J1)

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
  "code": "RG-M2-03",
  "message": "Stock insuffisant pour démarrer la préparation.",
  "details": { "article_id": 14, "manquant": "1.4000" }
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

`ADM` administrateur · `DIR` direction · `SAL` salle · `CUI` cuisine · `MAG` magasin · `ACH` achats · `CAI` caisse · `CPT` comptabilité.

## 5. Points d'entrée

### Socle (ET)

| Méthode | URL | Rôles | Réponse |
|---|---|---|---|
| GET | `/api/health` | public | `{ "db": "ok" }` ou 503 |

### M2 Cuisine et production (ET)

| Méthode | URL | Rôles | Description |
|---|---|---|---|
| GET | `/api/cuisine/bons?poste_id=&statut=` | CUI, SAL | bons de cuisine par poste et statut (écran rafraîchi toutes les 5–10 s) |
| POST | `/api/cuisine/lignes/{id}/demarrer` | CUI | Reçue → En préparation, déstockage (RG-M2-03) ; 422 `RG-M2-03` si stock insuffisant |
| POST | `/api/cuisine/lignes/{id}/prete` | CUI | En préparation → Prête |
| POST | `/api/cuisine/lignes/{id}/servir` | SAL | Prête → Servie, met à jour la ligne M1 (RG-M2-08) |
| GET | `/api/cuisine/lignes/{id}/cout` | CUI, DIR | coût matière de la ligne (RG-M2-06) |

### M0 Référentiel et carte · M1 Salle et commandes · M3 Stocks et appro · M4 Facturation et encaissement

À compléter par chaque responsable de module dans sa PR n°0, sur le même modèle (méthode, URL, rôles, description, codes RG en erreur). L'ET relit et valide.

## 6. Collection Bruno

Les requêtes de test sont dans `docs/api/bruno/` (une collection par module). Ouvrir le dossier avec Bruno, environnement `local` = `http://127.0.0.1:8000/api`.

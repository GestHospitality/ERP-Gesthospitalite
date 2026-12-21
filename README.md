# GestHospitalité – Restauration (ERP, HEEC M113)

ERP de gestion d'un restaurant, découpé en 5 modules :

| Module | Périmètre |
|---|---|
| **M0** | Référentiel et carte |
| **M1** | Salle et commandes |
| **M2** | Cuisine et production |
| **M3** | Stocks et approvisionnement |
| **M4** | Facturation et encaissement |

## Stack

- **Backend** : API Laravel 12 (PHP 8.5 via Laravel Herd)
- **Frontend** : React + Vite (client HTTP Axios commun)
- **Base de données** : MySQL 8.0 ou 8.4
- Pas de Docker : tout tourne directement sous Windows.

## Installation

### Prérequis

- [Git](https://git-scm.com/)
- [Laravel Herd](https://herd.laravel.com/) (fournit PHP et Composer)
- [Node.js](https://nodejs.org/) 22 LTS ou plus récent
- **MySQL Server 8.x** (pas le MySQL de XAMPP). Le service doit être démarré :
  ```powershell
  Start-Service MySQL80
  ```
  et le dossier `bin` de MySQL doit être dans le `PATH` (ex. `C:\Program Files\MySQL\MySQL Server 8.0\bin`).

### Étapes

```powershell
git clone <url-du-depot>
cd ERP-Gesthospitalite
git switch develop
```

Première installation (crée les bases `ghr_dev` / `ghr_test` et l'utilisateur `ghr`, le mot de passe root MySQL est demandé) :

```powershell
powershell -ExecutionPolicy Bypass -File scripts\setup.ps1 -CreateDb
```

Les fois suivantes (après un `git pull`, par exemple) :

```powershell
powershell -ExecutionPolicy Bypass -File scripts\setup.ps1
```

> ⚠️ Le script relance `migrate:fresh --seed` : la base locale `ghr_dev` est vidée puis remplie avec les données de démonstration.

### Démarrer le projet

Ouvrir **2 terminaux** :

```powershell
# Terminal 1 : API Laravel
cd backend
php artisan serve --no-reload
```

```powershell
# Terminal 2 : interface React
cd frontend
npm run dev
```

Ouvrir <http://localhost:5173> : la page doit afficher **« API et base de données OK »**.
L'API seule se vérifie sur <http://127.0.0.1:8000/api/health> (réponse `{"db":"ok"}`).

## Problèmes fréquents

| Symptôme | Solution |
|---|---|
| `Connection refused` / `SQLSTATE[HY000] [2002]` | MySQL n'est pas démarré : `Start-Service MySQL80` |
| `Unable to start curl module` au lancement de `php artisan serve` | Utiliser `php artisan serve --no-reload` |
| `composer create-project` ou `composer install` interrompu | `composer clear-cache` puis `composer install` |
| `PDO::MYSQL_ATTR_SSL_CA is deprecated` (PHP 8.5) | Déjà corrigé dans `config/database.php` (`Pdo\Mysql::ATTR_SSL_CA`) |

## Structure du dépôt

```
backend/    API Laravel 12 (routes/api.php, app/, database/, tests/)
frontend/   Interface React + Vite (src/api/client.js = client Axios commun)
scripts/    Scripts utilitaires (setup.ps1)
docs/       Documentation du projet
```

## Conventions

- Règles de code, nommage, base de données, tests et Git : [docs/conventions.md](docs/conventions.md).
- Contrat d'API (format des réponses, format d'erreur commun, points d'entrée) : [docs/api/README.md](docs/api/README.md).
- Branches : `feature/<module>-<n>-<sujet>` créée depuis `develop` (ex. `feature/m1-12-prise-commande`).
- Toute modification passe par une Pull Request vers `develop`.




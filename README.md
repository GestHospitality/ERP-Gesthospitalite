# Guest Hospitality (ERP hôtelier, HEEC M113)

ERP d'un petit hôtel, découpé en 5 modules (démarche v6) :

| Module | Périmètre |
|---|---|
| **M0** | Référentiel et administration (utilisateurs, rôles, types de chambres et tarifs, catégories de produits, paramètres) |
| **M1** | Clients et réservations (chambres, disponibilités, option petit-déjeuner / déjeuner, arrivée, départ) |
| **M2** | Gouvernante générale (chambres à nettoyer, attribution aux agents, contrôle, remise « Disponible ») |
| **M3** | Stocks et approvisionnement (produits, mouvements, fournisseurs, alertes, commandes) |
| **M4** | Facturation et paiements |

La version précédente (hôtel + restaurant) reste disponible dans git : `git switch --detach demo-restaurant`.
Scénario de démonstration : [docs/demo.md](docs/demo.md).

## Stack

- **Backend** : API Laravel 13 (PHP 8.6 via Laravel Herd)
- **Frontend** : React + Vite (client HTTP Axios commun)
- **Base de données** : MySQL 9.7 LTS conseillé (projet testé avec MySQL 8.0)
- Pas de Docker : tout tourne directement sous Windows.

## Installation

### Prérequis (tous gratuits)

| Programme | Version | Installation |
|---|---|---|
| [Laravel Herd](https://herd.laravel.com/windows) (PHP et Composer) | PHP 8.6 (8.4.1 minimum) | Puis dans PowerShell : `herd php:install 8.6`, `herd use 8.6`, fermer et rouvrir PowerShell |
| [Node.js](https://nodejs.org/) | 26 LTS (22 minimum) | Garder les choix proposés |
| [MySQL Community Server](https://dev.mysql.com/downloads/mysql/) | 9.7 LTS conseillé (projet testé avec MySQL 8.0) | Choisir la version « 9.7 LTS » puis « MSI Installer ». MySQL Configurator s'ouvre à la fin : garder les choix proposés et noter le mot de passe root |

Ne pas utiliser le MySQL de XAMPP, et l'arrêter s'il tourne (il occupe le même port 3306).

### Étapes

Avec le fichier zip : le décompresser dans `C:\` pour obtenir `C:\ERP-Gesthospitalite`. Avec Git : `git clone <url-du-depot>`. Ouvrir ensuite PowerShell dans le dossier du projet.

Première installation (crée les bases `ghr_dev` / `ghr_test` et l'utilisateur `ghr`, le mot de passe root MySQL est demandé) :

```powershell
$env:Path += ';C:\Program Files\MySQL\MySQL Server 9.7\bin'   # adapter au numéro de version installé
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
npm.cmd run dev
```

Ouvrir <http://localhost:5173> : la page de connexion fait choisir la section, puis demande `Admin` / `Admin-123` (identifiants de démo).
L'API seule se vérifie sur <http://127.0.0.1:8000/api/health> (réponse `{"db":"ok"}`).

## Problèmes fréquents

| Symptôme | Solution |
|---|---|
| `Connection refused` / `SQLSTATE[HY000] [2002]` | MySQL n'est pas démarré : ouvrir PowerShell en administrateur et lancer `Start-Service MySQL*` |
| `'mysql' est introuvable` pendant l'installation | Relancer la ligne `$env:Path += ...` ci-dessus dans la même fenêtre, avec le bon numéro de version |
| `npm.ps1 cannot be loaded because running scripts is disabled` | Utiliser `npm.cmd` au lieu de `npm` |
| `Unable to start curl module` au lancement de `php artisan serve` | Utiliser `php artisan serve --no-reload` |
| `composer create-project` ou `composer install` interrompu | `composer clear-cache` puis `composer install` |
| `PDO::MYSQL_ATTR_SSL_CA is deprecated` (PHP 8.5 et plus) | Déjà corrigé dans `config/database.php` (`Pdo\Mysql::ATTR_SSL_CA`) |

## Structure du dépôt

```
backend/    API Laravel 13 (routes/api.php, app/, database/, tests/)
frontend/   Interface React + Vite (src/api/client.js = client Axios commun)
scripts/    Scripts utilitaires (setup.ps1)
docs/       Documentation du projet
```

## Conventions

- Règles de code, nommage, base de données, tests et Git : [docs/conventions.md](docs/conventions.md).
- Contrat d'API (format des réponses, format d'erreur commun, points d'entrée) : [docs/api/README.md](docs/api/README.md).
- Branches : `feature/<module>-<n>-<sujet>` créée depuis `develop` (ex. `feature/m1-12-prise-commande`).
- Toute modification passe par une Pull Request vers `develop`.

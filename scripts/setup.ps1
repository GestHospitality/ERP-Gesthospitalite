# GestHospitalite - Restauration : installation locale (Windows, sans Docker)
#
# Premiere fois :  powershell -ExecutionPolicy Bypass -File scripts\setup.ps1 -CreateDb
# Ensuite       :  powershell -ExecutionPolicy Bypass -File scripts\setup.ps1
#
# ATTENTION : l'etape 5 lance "migrate:fresh --seed" (la base locale ghr_dev est videe).
# Fichier en ASCII pur : Windows PowerShell 5.1 lit les fichiers sans BOM en ANSI.

param(
    [switch]$CreateDb,
    [switch]$SkipFrontend
)

$ErrorActionPreference = 'Stop'
$Root     = Split-Path -Parent $PSScriptRoot
$Backend  = Join-Path $Root 'backend'
$Frontend = Join-Path $Root 'frontend'

function Write-Step([string]$text) {
    Write-Host ''
    Write-Host "==> $text" -ForegroundColor Cyan
}

# Lance une commande externe et echoue si son code de sortie n'est pas 0.
function Run([string]$exe, [string[]]$arguments) {
    & $exe @arguments
    if ($LASTEXITCODE -ne 0) {
        throw "La commande '$exe $($arguments -join ' ')' a echoue (code $LASTEXITCODE)."
    }
}

function Assert-Command([string]$name, [string]$hint) {
    if (-not (Get-Command $name -ErrorAction SilentlyContinue)) {
        throw "'$name' est introuvable. $hint"
    }
}

try {
    # 1. Prerequis
    Write-Step '1/6 Verification des prerequis'
    Assert-Command 'php' 'Installez Laravel Herd (PHP 8.4 minimum, 8.6 conseille).'
    Assert-Command 'composer' 'Installez Laravel Herd (fournit composer).'
    Assert-Command 'npm' 'Installez Node.js 26 LTS (22 minimum).'
    if ($CreateDb) {
        Assert-Command 'mysql' 'Ajoutez le dossier bin de MySQL Server 9.7 au PATH.'
    }
    & php -r 'exit(version_compare(PHP_VERSION, ''8.4.1'', ''>='') ? 0 : 1);'
    if ($LASTEXITCODE -ne 0) {
        throw 'PHP 8.4.1 ou plus recent est requis (8.6 conseille).'
    }
    Write-Host ('PHP ' + (& php -r 'echo PHP_VERSION;'))

    # 2. Fichiers d'environnement
    Write-Step '2/6 Fichiers d''environnement'
    $envBackend = Join-Path $Backend '.env'
    if (-not (Test-Path $envBackend)) {
        Copy-Item (Join-Path $Backend '.env.example') $envBackend
        Write-Host 'backend/.env cree depuis .env.example'
    } else {
        Write-Host 'backend/.env existe deja'
    }
    $envFrontend = Join-Path $Frontend '.env.local'
    if (-not $SkipFrontend) {
        if (-not (Test-Path $envFrontend)) {
            Copy-Item (Join-Path $Frontend '.env.example') $envFrontend
            Write-Host 'frontend/.env.local cree depuis .env.example'
        } else {
            Write-Host 'frontend/.env.local existe deja'
        }
    }

    # 3. Bases de donnees (optionnel)
    Write-Step '3/6 Bases de donnees'
    if ($CreateDb) {
        Write-Host 'Mot de passe root MySQL demande ci-dessous.'
        $sql = @(
            'CREATE DATABASE IF NOT EXISTS ghr_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;',
            'CREATE DATABASE IF NOT EXISTS ghr_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;',
            "CREATE USER IF NOT EXISTS 'ghr'@'%' IDENTIFIED BY 'ghr_local';",
            "GRANT ALL PRIVILEGES ON ghr_dev.* TO 'ghr'@'%';",
            "GRANT ALL PRIVILEGES ON ghr_test.* TO 'ghr'@'%';",
            'FLUSH PRIVILEGES;'
        ) -join "`n"
        $sql | & mysql -u root -p -h 127.0.0.1
        if ($LASTEXITCODE -ne 0) {
            throw 'Creation des bases MySQL echouee (service MySQL demarre ? mot de passe root ?).'
        }
        Write-Host 'Bases ghr_dev et ghr_test pretes.'
    } else {
        Write-Host 'Ignore (ajoutez -CreateDb la premiere fois).'
    }

    # 4. Dependances backend
    Write-Step '4/6 Dependances backend (composer)'
    Push-Location $Backend
    try {
        Run 'composer' @('install', '--no-interaction')
        $appKey = Select-String -Path $envBackend -Pattern '^APP_KEY=(.*)$'
        if (-not $appKey -or [string]::IsNullOrWhiteSpace($appKey.Matches[0].Groups[1].Value)) {
            Run 'php' @('artisan', 'key:generate')
        } else {
            Write-Host 'APP_KEY deja defini'
        }
    } finally {
        Pop-Location
    }

    # 5. Migrations + donnees de demo (base locale uniquement)
    Write-Step '5/6 Migrations et donnees de demonstration'
    $dbHost = Select-String -Path $envBackend -Pattern '^DB_HOST=(.*)$'
    $dbHostValue = if ($dbHost) { $dbHost.Matches[0].Groups[1].Value.Trim() } else { '' }
    if ($dbHostValue -ne '127.0.0.1' -and $dbHostValue -ne 'localhost') {
        throw "DB_HOST='$dbHostValue' : migrate:fresh refuse hors base locale (127.0.0.1 ou localhost)."
    }
    Push-Location $Backend
    try {
        Run 'php' @('artisan', 'migrate:fresh', '--seed', '--force')
    } finally {
        Pop-Location
    }

    # 6. Dependances frontend
    Write-Step '6/6 Dependances frontend (npm)'
    if ($SkipFrontend) {
        Write-Host 'Ignore (-SkipFrontend).'
    } else {
        Push-Location $Frontend
        try {
            Run 'npm' @('install')
        } finally {
            Pop-Location
        }
    }

    Write-Host ''
    Write-Host 'Installation terminee.' -ForegroundColor Green
    Write-Host ''
    Write-Host 'Pour demarrer (2 terminaux) :'
    Write-Host '  Terminal 1 : cd backend  ; php artisan serve --no-reload   -> http://127.0.0.1:8000/api/health'
    Write-Host '  Terminal 2 : cd frontend ; npm.cmd run dev                -> http://localhost:5173'
    exit 0
} catch {
    Write-Host ''
    Write-Host "ERREUR : $($_.Exception.Message)" -ForegroundColor Red
    exit 1
}

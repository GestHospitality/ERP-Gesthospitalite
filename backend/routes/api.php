<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TableauDeBordController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Santé de l'API : vérifie que la base de données répond.
Route::get('/health', function () {
    try {
        DB::select('SELECT 1');

        return response()->json(['db' => 'ok']);
    } catch (Throwable $e) {
        return response()->json([
            'code' => 'DB_UNAVAILABLE',
            'message' => 'La base de données ne répond pas.',
            'details' => [],
        ], 503);
    }
});

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// Rôles : ADM administrateur (passe partout), DIR directeur, REC réceptionniste,
// HSK gouvernante générale, MAG magasinier, CAI caissier.
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/moi', [AuthController::class, 'moi']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/tableau-de-bord', [TableauDeBordController::class, 'index'])->middleware('role:DIR');

    // Un fichier par module
    require __DIR__.'/api/referentiel.php';   // M0
    require __DIR__.'/api/reservations.php';  // M1
    require __DIR__.'/api/housekeeping.php';  // M2
    require __DIR__.'/api/stock.php';         // M3
    require __DIR__.'/api/facturation.php';   // M4
});

<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Santé de l'API : vérifie que la base de données répond.
Route::get('/health', function () {
    try {
        DB::select('SELECT 1');

        return response()->json(['db' => 'ok']);
    } catch (\Throwable $e) {
        return response()->json([
            'code' => 'DB_UNAVAILABLE',
            'message' => 'La base de données ne répond pas.',
            'details' => [],
        ], 503);
    }
});

// Routes des modules (un fichier par module, ajouté par son responsable) :
// require __DIR__.'/api/referentiel.php';
// require __DIR__.'/api/salle.php';
// require __DIR__.'/api/cuisine.php';
// require __DIR__.'/api/stock.php';
// require __DIR__.'/api/facturation.php';

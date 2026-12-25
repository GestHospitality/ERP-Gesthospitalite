<?php

use App\Http\Controllers\Admin\CategorieProduitController;
use App\Http\Controllers\Admin\ParametreController;
use App\Http\Controllers\Admin\TypeChambreController;
use App\Http\Controllers\Admin\UtilisateurController;
use Illuminate\Support\Facades\Route;

// M0 Référentiel et administration. Lecture : tout utilisateur connecté. Écriture : administrateur.
Route::get('/roles', [ParametreController::class, 'roles']);
Route::get('/parametres', [ParametreController::class, 'index']);
Route::get('/types-chambre', [TypeChambreController::class, 'index']);
Route::get('/categories-produits', [CategorieProduitController::class, 'index']);
Route::get('/utilisateurs', [UtilisateurController::class, 'index'])->middleware('role:DIR');

Route::middleware('role:ADM')->group(function () {
    Route::put('/parametres/{cle}', [ParametreController::class, 'update']);
    Route::apiResource('types-chambre', TypeChambreController::class)->except(['index'])->parameters(['types-chambre' => 'id']);
    Route::apiResource('categories-produits', CategorieProduitController::class)->except(['index'])->parameters(['categories-produits' => 'id']);
    Route::apiResource('utilisateurs', UtilisateurController::class)->except(['index'])->parameters(['utilisateurs' => 'id']);
});

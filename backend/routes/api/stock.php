<?php

use App\Http\Controllers\Stock\CommandeAchatController;
use App\Http\Controllers\Stock\FournisseurController;
use App\Http\Controllers\Stock\ProduitController;
use App\Http\Controllers\Stock\StockController;
use Illuminate\Support\Facades\Route;

// M3 Stocks et approvisionnement. Écriture : magasinier.
Route::middleware('role:MAG,HSK,DIR')->group(function () {
    Route::get('/produits', [ProduitController::class, 'index']);
    Route::get('/produits/{id}', [ProduitController::class, 'show']);
});

Route::middleware('role:MAG,DIR')->group(function () {
    Route::get('/stocks/mouvements', [StockController::class, 'mouvements']);
    Route::get('/stocks/a-commander', [StockController::class, 'aCommander']);
    Route::get('/fournisseurs', [FournisseurController::class, 'index']);
    Route::get('/achats', [CommandeAchatController::class, 'index']);
    Route::get('/achats/{commande}', [CommandeAchatController::class, 'show']);
});

Route::middleware('role:MAG')->group(function () {
    Route::apiResource('produits', ProduitController::class)->except(['index', 'show'])->parameters(['produits' => 'id']);
    Route::post('/stocks/pertes', [StockController::class, 'perte']);
    Route::post('/stocks/entrees', [StockController::class, 'entree']);
    Route::apiResource('fournisseurs', FournisseurController::class)->except(['index'])->parameters(['fournisseurs' => 'id']);
    Route::post('/achats', [CommandeAchatController::class, 'store']);
    Route::post('/achats/{commande}/envoyer', [CommandeAchatController::class, 'envoyer']);
    Route::post('/achats/{commande}/recevoir', [CommandeAchatController::class, 'recevoir']);
    Route::post('/achats/{commande}/annuler', [CommandeAchatController::class, 'annuler']);
});

<?php

use App\Http\Controllers\Facturation\FactureController;
use Illuminate\Support\Facades\Route;

// M4 Facturation et paiements. Les factures sont préparées au départ (réception) ; le caissier encaisse.
Route::middleware('role:CAI,REC,DIR')->group(function () {
    Route::get('/factures', [FactureController::class, 'index']);
    Route::get('/factures/{facture}', [FactureController::class, 'show']);
    Route::get('/paiements', [FactureController::class, 'paiements']);
});

Route::post('/factures/{facture}/payer', [FactureController::class, 'payer'])->middleware('role:CAI');

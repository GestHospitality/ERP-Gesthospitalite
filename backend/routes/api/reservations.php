<?php

use App\Http\Controllers\Hebergement\ChambreController;
use App\Http\Controllers\Hebergement\ClientController;
use App\Http\Controllers\Hebergement\ReservationController;
use Illuminate\Support\Facades\Route;

// M1 Clients et réservations. Écriture : réceptionniste.
Route::middleware('role:REC,CAI,HSK,DIR')->group(function () {
    Route::get('/chambres', [ChambreController::class, 'index']);
    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::get('/reservations/{reservation}', [ReservationController::class, 'show']);
});

Route::middleware('role:REC,DIR')->group(function () {
    Route::get('/clients', [ClientController::class, 'index']);
    Route::get('/clients/{id}', [ClientController::class, 'show']);
    Route::get('/chambres/{id}', [ChambreController::class, 'show']);
    Route::get('/reception/planning', [ReservationController::class, 'planning']);
    Route::get('/reception/disponibles', [ReservationController::class, 'disponibles']);
});

Route::middleware('role:REC')->group(function () {
    Route::apiResource('clients', ClientController::class)->except(['index', 'show'])->parameters(['clients' => 'id']);
    Route::post('/reservations', [ReservationController::class, 'store']);
    Route::post('/reservations/{reservation}/arrivee', [ReservationController::class, 'arrivee']);
    Route::post('/reservations/{reservation}/facturer', [ReservationController::class, 'facturer']);
    Route::post('/reservations/{reservation}/cloturer', [ReservationController::class, 'cloturer']);
    Route::post('/reservations/{reservation}/annuler', [ReservationController::class, 'annuler']);
});

// Ajout de chambres et mise hors service : administrateur (ADM passe partout)
Route::middleware('role:ADM')->group(function () {
    Route::apiResource('chambres', ChambreController::class)->except(['index', 'show'])->parameters(['chambres' => 'id']);
});

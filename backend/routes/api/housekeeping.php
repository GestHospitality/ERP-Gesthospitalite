<?php

use App\Http\Controllers\Housekeeping\AgentMenageController;
use App\Http\Controllers\Housekeeping\TacheMenageController;
use Illuminate\Support\Facades\Route;

// M2 Housekeeping. Attribution et contrôle réservés à la gouvernante générale.
Route::middleware('role:HSK,REC,DIR')->group(function () {
    Route::get('/housekeeping/tableau', [TacheMenageController::class, 'tableau']);
    Route::get('/taches-menage', [TacheMenageController::class, 'index']);
    Route::get('/taches-menage/{tache}', [TacheMenageController::class, 'show']);
    Route::get('/agents-menage', [AgentMenageController::class, 'index']);
});

Route::middleware('role:HSK')->group(function () {
    Route::post('/taches-menage', [TacheMenageController::class, 'store']);
    Route::post('/taches-menage/{tache}/attribuer', [TacheMenageController::class, 'attribuer']);
    Route::post('/taches-menage/{tache}/terminer', [TacheMenageController::class, 'terminer']);
    Route::post('/taches-menage/{tache}/controler', [TacheMenageController::class, 'controler']);
    Route::apiResource('agents-menage', AgentMenageController::class)->except(['index'])->parameters(['agents-menage' => 'id']);
});

<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MedicamentController;
use App\Http\Controllers\PharmacieController;
use App\Http\Controllers\OrdonnanceController;
use App\Http\Controllers\ReservationController;

Route::get('/ping',fn ()=>'Bikis API OK');
Route ::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Recherche publique de médicaments (limitée à 60 requêtes / minute)
Route::get('/medicaments/recherche', [MedicamentController::class, 'recherche'])->middleware('throttle:60,1');

// Liste publique des pharmacies (ouvertes puis les plus proches)
Route::get('/pharmacies', [PharmacieController::class, 'index'])->middleware('throttle:60,1');

// Fiche publique d'une pharmacie (slug = identifiant texte, ex : "jagger")
Route::get('/pharmacies/{slug}', [PharmacieController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->middleware('throttle:60,1');

// Scan d'ordonnance : rapprochement des lignes lues + disponibilité en pharmacie
Route::middleware('throttle:30,1')->prefix('ordonnances')->group(function () {
    Route::post('/analyser', [OrdonnanceController::class, 'analyser']);
    Route::post('/disponibilites', [OrdonnanceController::class, 'disponibilites']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/me', [AuthController::class, 'updateProfile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Lecture d'ordonnance par Claude : payant, donc réservé aux comptes
    // connectés et limité à 10 scans par heure et par utilisateur
    Route::post('/ordonnances/scan', [OrdonnanceController::class, 'scan'])->middleware('throttle:10,60');

    // Réservations du client connecté
    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::get('/reservations/{id}', [ReservationController::class, 'show'])->whereNumber('id');
    Route::post('/reservations', [ReservationController::class, 'store'])->middleware('throttle:20,60');
    Route::post('/reservations/{id}/annuler', [ReservationController::class, 'annuler'])->whereNumber('id');
    // Développement uniquement (renvoie 404 en production) : simule la réponse de la pharmacie
    Route::post('/reservations/{id}/simuler', [ReservationController::class, 'simuler'])->whereNumber('id');
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/ping', fn () => response()->json(['message' => 'Bikis API OK']));

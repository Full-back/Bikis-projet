<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MedicamentController;
use App\Http\Controllers\PharmacieController;
use App\Http\Controllers\OrdonnanceController;
use App\Http\Controllers\OrdonnanceHistoriqueController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\Pro;
use App\Http\Controllers\Admin;

Route::get('/ping',fn ()=>'Bikis API OK');
// Limite les essais de mot de passe (10 / minute)
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,60');
// Confirmation de l'email par code (3 codes faux = adresse bloquée 15 min)
Route::post('/register/verifier', [AuthController::class, 'verifierInscription'])->middleware('throttle:10,10');
Route::post('/register/renvoyer', [AuthController::class, 'renvoyerCode'])->middleware('throttle:3,10');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
// Connexion séparée de l'espace pharmacie (pharmaciens uniquement)
Route::post('/pro/login', [AuthController::class, 'loginPro'])->middleware('throttle:10,1');
// Une pharmacie demande un compte (validé ensuite par un administrateur)
Route::post('/pro/inscription', [AuthController::class, 'inscriptionPharmacie'])->middleware('throttle:5,60');
// Connexion séparée de l'administration
Route::post('/admin/login', [AuthController::class, 'loginAdmin'])->middleware('throttle:5,1');
// Réglages publics (téléphone du support, inscriptions ouvertes)
Route::get('/parametres/publics', [AuthController::class, 'parametresPublics']);

// Recherche publique de médicaments (limitée à 60 requêtes / minute)
Route::get('/medicaments/recherche', [MedicamentController::class, 'recherche'])->middleware('throttle:60,1');
// Fiche d'un médicament par code-barres (scan) ou slug — après "recherche" pour ne pas la masquer
Route::get('/medicaments/{code}', [MedicamentController::class, 'fiche'])
    ->where('code', '[A-Za-z0-9\-]{2,64}')
    ->middleware('throttle:60,1');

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
    Route::put('/me/password', [AuthController::class, 'changerMotDePasse'])->middleware('throttle:5,10');
    Route::post('/logout', [AuthController::class, 'logout']);

    // Lecture d'ordonnance par Claude : payant, donc réservé aux comptes
    // connectés et limité à 10 scans par heure et par utilisateur
    Route::post('/ordonnances/scan', [OrdonnanceController::class, 'scan'])->middleware('throttle:10,60');

    // Historique des ordonnances du client ({id} numérique : ne masque pas /scan, /analyser...)
    Route::get('/ordonnances', [OrdonnanceHistoriqueController::class, 'index']);
    Route::post('/ordonnances', [OrdonnanceHistoriqueController::class, 'store'])->middleware('throttle:30,60');
    Route::get('/ordonnances/{id}', [OrdonnanceHistoriqueController::class, 'show'])->whereNumber('id');
    Route::patch('/ordonnances/{id}', [OrdonnanceHistoriqueController::class, 'update'])->whereNumber('id');
    Route::delete('/ordonnances/{id}', [OrdonnanceHistoriqueController::class, 'destroy'])->whereNumber('id');

    // Réservations du client connecté
    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::get('/reservations/{id}', [ReservationController::class, 'show'])->whereNumber('id');
    Route::post('/reservations', [ReservationController::class, 'store'])->middleware('throttle:20,60');
    Route::post('/reservations/{id}/annuler', [ReservationController::class, 'annuler'])->whereNumber('id');
    // Développement uniquement (renvoie 404 en production) : simule la réponse de la pharmacie
    Route::post('/reservations/{id}/simuler', [ReservationController::class, 'simuler'])->whereNumber('id');

    // ---------------- Espace pharmacie (comptes pharmaciens uniquement) ----------------
    Route::middleware(['pharmacien', 'throttle:120,1'])->prefix('pro')->group(function () {
        Route::get('/tableau-de-bord', [Pro\OfficineController::class, 'tableauDeBord']);
        Route::get('/statistiques', [Pro\OfficineController::class, 'statistiques']);

        // Notifications push de cet appareil
        Route::get('/push', [Pro\PushController::class, 'etat']);
        Route::post('/push', [Pro\PushController::class, 'abonner'])->middleware('throttle:20,60');
        Route::delete('/push', [Pro\PushController::class, 'desabonner']);
        Route::post('/push/test', [Pro\PushController::class, 'test'])->middleware('throttle:5,1');
        Route::get('/officine', [Pro\OfficineController::class, 'show']);
        Route::put('/officine', [Pro\OfficineController::class, 'update']);

        Route::get('/catalogue', [Pro\StockController::class, 'catalogue']);
        Route::get('/stocks', [Pro\StockController::class, 'index']);
        Route::post('/stocks', [Pro\StockController::class, 'store']);
        Route::patch('/stocks', [Pro\StockController::class, 'majGroupee']);
        Route::post('/stocks/import', [Pro\StockController::class, 'import'])->middleware('throttle:30,60');
        Route::get('/stocks/export', [Pro\StockController::class, 'export']);
        Route::patch('/stocks/{id}', [Pro\StockController::class, 'update'])->whereNumber('id');
        Route::delete('/stocks/{id}', [Pro\StockController::class, 'destroy'])->whereNumber('id');

        Route::get('/reservations', [Pro\ReservationController::class, 'index']);
        Route::get('/reservations/code/{code}', [Pro\ReservationController::class, 'parCode'])->where('code', '[A-Za-z0-9]{4,12}');
        Route::get('/reservations/{id}', [Pro\ReservationController::class, 'show'])->whereNumber('id');
        Route::post('/reservations/{id}/accepter', [Pro\ReservationController::class, 'accepter'])->whereNumber('id');
        Route::post('/reservations/{id}/refuser', [Pro\ReservationController::class, 'refuser'])->whereNumber('id');
        Route::post('/reservations/{id}/prete', [Pro\ReservationController::class, 'prete'])->whereNumber('id');
        Route::post('/reservations/{id}/recuperee', [Pro\ReservationController::class, 'recuperee'])->whereNumber('id');
    });

    // ---------------- Administration (chaque groupe exige son autorisation) ----------------
    Route::middleware(['admin', 'throttle:120,1'])->prefix('admin')->group(function () {
        Route::middleware('admin:pharmacies')->group(function () {
            Route::get('/pharmacies', [Admin\PharmacieController::class, 'index']);
            Route::get('/pharmacies/{id}', [Admin\PharmacieController::class, 'show'])->whereNumber('id');
            Route::post('/pharmacies/{id}/activer', [Admin\PharmacieController::class, 'activer'])->whereNumber('id');
            Route::post('/pharmacies/{id}/suspendre', [Admin\PharmacieController::class, 'suspendre'])->whereNumber('id');
            Route::post('/pharmacies/{id}/reactiver', [Admin\PharmacieController::class, 'reactiver'])->whereNumber('id');
            Route::delete('/pharmacies/{id}', [Admin\PharmacieController::class, 'supprimer'])->whereNumber('id')->middleware('throttle:20,60');
        });
        Route::middleware('admin:utilisateurs')->group(function () {
            Route::get('/utilisateurs', [Admin\UtilisateurController::class, 'index']);
            Route::get('/utilisateurs/{id}', [Admin\UtilisateurController::class, 'show'])->whereNumber('id');
            Route::post('/utilisateurs/{id}/suspendre', [Admin\UtilisateurController::class, 'suspendre'])->whereNumber('id');
            Route::post('/utilisateurs/{id}/reactiver', [Admin\UtilisateurController::class, 'reactiver'])->whereNumber('id');
            Route::delete('/utilisateurs/{id}', [Admin\UtilisateurController::class, 'supprimer'])->whereNumber('id')->middleware('throttle:20,60');
        });
        Route::middleware('admin:roles')->group(function () {
            Route::get('/roles', [Admin\UtilisateurController::class, 'roles']);
            Route::put('/utilisateurs/{id}/role', [Admin\UtilisateurController::class, 'changerRole'])->whereNumber('id');
        });
        Route::middleware('admin:medicaments')->group(function () {
            Route::get('/medicaments', [Admin\MedicamentController::class, 'index']);
            Route::get('/medicaments/catalogue', [Admin\MedicamentController::class, 'catalogue']);
            Route::post('/medicaments/valider', [Admin\MedicamentController::class, 'valider']);
            Route::post('/medicaments/refuser', [Admin\MedicamentController::class, 'refuser']);
            Route::put('/medicaments/{id}', [Admin\MedicamentController::class, 'update'])->whereNumber('id');
            Route::post('/medicaments/{id}/fusionner', [Admin\MedicamentController::class, 'fusionner'])->whereNumber('id');
        });
        Route::get('/activites', [Admin\ActiviteController::class, 'index'])->middleware('admin:activites');
        Route::get('/statistiques', [Admin\StatistiqueController::class, 'index'])->middleware('admin:statistiques');
        Route::middleware('admin:parametres')->group(function () {
            Route::get('/parametres', [Admin\ParametreController::class, 'index']);
            Route::put('/parametres', [Admin\ParametreController::class, 'update']);
        });
    });
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/ping', fn () => response()->json(['message' => 'Bikis API OK']));

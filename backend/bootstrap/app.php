<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Routes /api/pro/* : comptes pharmaciens uniquement
        $middleware->alias([
            'pharmacien' => \App\Http\Middleware\EstPharmacien::class,
            'admin'      => \App\Http\Middleware\EstAdmin::class, // 'admin:pharmacies' vérifie une autorisation
        ]);
        // Derrière le proxy de Render : vraie IP du client (limites de requêtes) et HTTPS reconnu
        $middleware->trustProxies(at: '*');
        // En-têtes de sécurité sur toutes les réponses (API et web)
        $middleware->append(\App\Http\Middleware\EnTetesSecurite::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

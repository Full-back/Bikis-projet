<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * À lancer sur le serveur avant la mise en ligne :  php artisan bikis:verifier-production
 * N'affiche JAMAIS la valeur d'un secret : seulement « OK » ou ce qu'il faut corriger.
 */
class VerifierProduction extends Command
{
    protected $signature = 'bikis:verifier-production';

    protected $description = 'Vérifie les réglages de sécurité indispensables avant la mise en production';

    public function handle(): int
    {
        $https = fn ($url) => str_starts_with((string) $url, 'https://');

        $controles = [
            'APP_ENV = production'                 => app()->environment('production'),
            'APP_DEBUG = false (pas de détails d’erreur)' => ! config('app.debug'),
            'APP_KEY définie'                      => filled(config('app.key')),
            'APP_URL en https'                     => $https(config('app.url')),
            'FRONTEND_URL en https'                => $https(env('FRONTEND_URL')),
            'Clés VAPID (notifications push)'      => filled(env('VAPID_PUBLIC_KEY')) && filled(env('VAPID_PRIVATE_KEY')),
            'Expiration des jetons Sanctum'        => (int) config('sanctum.expiration') > 0,
            'Base de données ≠ root'               => config('database.connections.' . config('database.default') . '.username') !== 'root',
            'Mot de passe base de données défini'  => filled(config('database.connections.' . config('database.default') . '.password')),
        ];

        $erreurs = 0;
        foreach ($controles as $libelle => $ok) {
            $ok ? $this->line("  <info>✔</info> {$libelle}") : $this->line("  <error>✘</error> {$libelle}");
            $erreurs += $ok ? 0 : 1;
        }

        $this->newLine();
        if ($erreurs) {
            $this->error("{$erreurs} point(s) à corriger dans le fichier .env du serveur avant la mise en ligne.");

            return self::FAILURE;
        }
        $this->info('Configuration prête pour la production.');

        return self::SUCCESS;
    }
}

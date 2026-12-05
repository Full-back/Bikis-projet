<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/**
 * Génère les clés VAPID des notifications push et les écrit dans .env.
 *   php artisan bikis:vapid            -> seulement si elles n'existent pas encore
 *   php artisan bikis:vapid --force    -> en crée de nouvelles (les abonnements existants deviennent invalides)
 * La clé privée n'est jamais affichée.
 */
class GenererVapid extends Command
{
    protected $signature = 'bikis:vapid {--force : remplacer les clés existantes}';

    protected $description = 'Génère les clés des notifications push (VAPID) dans .env';

    public function handle(): int
    {
        $fichier = base_path('.env');
        if (! is_file($fichier)) {
            $this->error('Fichier .env introuvable.');
            return self::FAILURE;
        }

        $contenu = file_get_contents($fichier);
        $existe = preg_match('/^VAPID_PRIVATE_KEY=.+$/m', $contenu);
        if ($existe && ! $this->option('force')) {
            $this->info('Les clés push existent déjà (utilisez --force pour les remplacer).');
            return self::SUCCESS;
        }
        if ($existe && ! $this->confirm('Remplacer les clés ? Les pharmacies devront réactiver les notifications.', false)) {
            return self::FAILURE;
        }

        $cles = VAPID::createVapidKeys();
        foreach (['VAPID_PUBLIC_KEY' => $cles['publicKey'], 'VAPID_PRIVATE_KEY' => $cles['privateKey']] as $nom => $valeur) {
            $ligne = "{$nom}={$valeur}";
            $contenu = preg_match("/^{$nom}=.*$/m", $contenu)
                ? preg_replace("/^{$nom}=.*$/m", $ligne, $contenu)
                : rtrim($contenu) . PHP_EOL . $ligne . PHP_EOL;
        }
        file_put_contents($fichier, $contenu);

        $this->call('config:clear');
        $this->info('Clés push enregistrées dans .env (VAPID_PUBLIC_KEY, VAPID_PRIVATE_KEY).');

        return self::SUCCESS;
    }
}

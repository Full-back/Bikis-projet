<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Secours : définir le mot de passe d'un compte (ex. administrateur qui l'a oublié).
 * Le mot de passe est saisi de façon masquée, jamais passé en argument (historique du terminal).
 *   php artisan bikis:mot-de-passe admin@bikis.cg
 */
class ChangerMotDePasse extends Command
{
    protected $signature = 'bikis:mot-de-passe {email}';

    protected $description = 'Définit un nouveau mot de passe pour un compte et ferme toutes ses sessions';

    public function handle(): int
    {
        $user = User::where('email', strtolower(trim($this->argument('email'))))->first();
        if (! $user) {
            $this->error('Aucun compte avec cet email.');

            return self::FAILURE;
        }

        $minimum = $user->role === 'admin' ? 10 : 8;
        $mdp = (string) $this->secret("Nouveau mot de passe ({$minimum} caractères minimum)");
        if (mb_strlen($mdp) < $minimum) {
            $this->error("Trop court : {$minimum} caractères minimum.");

            return self::FAILURE;
        }
        if ($mdp !== (string) $this->secret('Confirmez le mot de passe')) {
            $this->error('Les deux saisies ne correspondent pas.');

            return self::FAILURE;
        }

        $user->password = $mdp;
        $user->save();
        $user->tokens()->delete();
        $this->info("Mot de passe changé pour {$user->name}. Toutes ses sessions ont été fermées.");

        return self::SUCCESS;
    }
}

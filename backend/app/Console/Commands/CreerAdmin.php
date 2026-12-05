<?php

namespace App\Console\Commands;

use App\Models\Activite;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Crée un administrateur (ou promeut un compte existant).
 *   php artisan bikis:admin admin@bikis.cg            -> super-administrateur (toutes les autorisations)
 *   php artisan bikis:admin modo@bikis.cg --limite    -> administrateur sans autorisation (à cocher ensuite dans /admin)
 * Le mot de passe est demandé de façon masquée.
 */
class CreerAdmin extends Command
{
    protected $signature = 'bikis:admin {email : email de connexion} {--nom=Administrateur : nom affiché} {--limite : ne pas donner toutes les autorisations}';

    protected $description = 'Crée un compte administrateur Bikis';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        if (Validator::make(['email' => $email], ['email' => 'required|email'])->fails()) {
            $this->error('Email invalide.');
            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            $password = $this->secret('Mot de passe (10 caractères minimum)');
            if (! $password || strlen($password) < 10) {
                $this->error('Mot de passe trop court (10 caractères minimum pour un administrateur).');
                return self::FAILURE;
            }
            if ($password !== $this->secret('Confirmez le mot de passe')) {
                $this->error('Les mots de passe ne correspondent pas.');
                return self::FAILURE;
            }
            $user = User::create(['name' => $this->option('nom'), 'email' => $email, 'password' => $password]);
        } elseif (! $this->confirm("Le compte {$email} ({$user->role}) existe déjà. En faire un administrateur ?", false)) {
            return self::FAILURE;
        }

        $user->role = 'admin';
        $user->pharmacie_id = null;
        $user->actif = true;
        $user->permissions = $this->option('limite') ? [] : ['*'];
        $user->save();

        Activite::enregistrer('utilisateur.role', $user, "Administrateur créé en ligne de commande : {$user->email}", [], $user);
        $this->info(($this->option('limite') ? 'Administrateur' : 'Super-administrateur') . " prêt : {$email}. Connexion : /admin/connexion");

        return self::SUCCESS;
    }
}

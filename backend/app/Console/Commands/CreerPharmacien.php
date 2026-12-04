<?php

namespace App\Console\Commands;

use App\Models\Pharmacie;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Crée (ou rattache) un compte pharmacien à une pharmacie.
 *   php artisan bikis:pharmacien jagger contact@jagger.cg
 * Le mot de passe est demandé de façon masquée : il n'apparaît jamais dans le code ni l'historique.
 */
class CreerPharmacien extends Command
{
    protected $signature = 'bikis:pharmacien {pharmacie : slug de la pharmacie, ex : jagger} {email : email de connexion} {--nom= : nom affiché}';

    protected $description = 'Crée ou rattache un compte pharmacien à une pharmacie';

    public function handle(): int
    {
        $pharmacie = Pharmacie::where('slug', $this->argument('pharmacie'))->first();
        if (! $pharmacie) {
            $this->error('Pharmacie introuvable. Slugs disponibles : ' . Pharmacie::pluck('slug')->implode(', '));
            return self::FAILURE;
        }

        $email = strtolower(trim($this->argument('email')));
        if (Validator::make(['email' => $email], ['email' => 'required|email'])->fails()) {
            $this->error('Email invalide.');
            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            $password = $this->secret('Mot de passe (8 caractères minimum)');
            if (! $password || strlen($password) < 8) {
                $this->error('Mot de passe trop court.');
                return self::FAILURE;
            }
            if ($password !== $this->secret('Confirmez le mot de passe')) {
                $this->error('Les mots de passe ne correspondent pas.');
                return self::FAILURE;
            }
            $user = User::create([
                'name'     => $this->option('nom') ?: $pharmacie->nom,
                'email'    => $email,
                'password' => $password, // haché automatiquement (cast "hashed")
            ]);
        } elseif (! $this->confirm("Le compte {$email} existe déjà. Le rattacher à « {$pharmacie->nom} » ?", true)) {
            return self::FAILURE;
        }

        // role / pharmacie_id hors $fillable : affectation directe volontaire
        $user->role = 'pharmacien';
        $user->pharmacie_id = $pharmacie->id;
        $user->save();

        $this->info("Compte pharmacien prêt : {$email} → {$pharmacie->nom}");
        return self::SUCCESS;
    }
}

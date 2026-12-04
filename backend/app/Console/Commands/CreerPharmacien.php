<?php

namespace App\Console\Commands;

use App\Models\Pharmacie;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Crée (ou rattache) un compte pharmacien à une pharmacie ; crée aussi la pharmacie si elle n'existe pas.
 *   php artisan bikis:pharmacien pharmacie-du-centre contact@exemple.cg
 * Le mot de passe est demandé de façon masquée : il n'apparaît jamais dans le code ni l'historique.
 */
class CreerPharmacien extends Command
{
    protected $signature = 'bikis:pharmacien {pharmacie : identifiant de la pharmacie, ex : pharmacie-du-centre} {email : email de connexion} {--nom= : nom affiché}';

    protected $description = 'Crée ou rattache un compte pharmacien à une pharmacie';

    public function handle(): int
    {
        $slug = Str::slug($this->argument('pharmacie'));
        $pharmacie = Pharmacie::where('slug', $slug)->first();

        // Pharmacie inconnue : on la crée (le reste se complète ensuite depuis l'espace /pro)
        if (! $pharmacie) {
            if (! $this->confirm("La pharmacie « {$slug} » n'existe pas. La créer ?", true)) {
                return self::FAILURE;
            }
            // Nom proposé : "pharmacie-du-centre" -> "Pharmacie du Centre" (sans doubler "Pharmacie")
            $base = Str::headline(preg_replace('/^pharmacie-/', '', $slug));
            $nom = trim((string) $this->ask('Nom de la pharmacie', 'Pharmacie ' . $base));
            $pharmacie = Pharmacie::create([
                'slug'      => $slug,
                'nom'       => $nom,
                'telephone' => $this->ask('Téléphone (facultatif)') ?: null,
                'quartier'  => $this->ask('Quartier (facultatif)') ?: null,
                'actif'     => true,
            ]);
            $this->info("Pharmacie créée : {$pharmacie->nom} ({$slug}). Horaires, adresse et position se renseignent dans /pro.");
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

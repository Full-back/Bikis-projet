<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // firstOrCreate : ne recrée pas l'utilisateur s'il existe déjà
        if (! User::where('email', 'test@example.com')->exists()) {
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }

        // Base de référence des médicaments uniquement.
        // Les pharmacies ne sont plus fictives : elles sont créées avec
        // `php artisan bikis:pharmacien {slug} {email}` puis gèrent leurs stocks depuis l'espace /pro.
        $this->call([
            MedicamentSeeder::class,
        ]);
    }
}

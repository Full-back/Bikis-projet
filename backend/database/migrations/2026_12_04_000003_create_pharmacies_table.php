<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacies', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();          // ex : "jagger"
            $table->string('nom');
            $table->string('telephone')->nullable();
            $table->string('adresse')->nullable();
            $table->string('quartier')->nullable();
            $table->string('repere')->nullable();      // point de repère (utile à Brazzaville)
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->time('heure_ouverture')->nullable();
            $table->time('heure_fermeture')->nullable();
            $table->boolean('est_de_garde')->default(false);
            $table->boolean('actif')->default(true);   // pour masquer une pharmacie sans la supprimer
            $table->timestamps();

            $table->index('quartier');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacies');
    }
};

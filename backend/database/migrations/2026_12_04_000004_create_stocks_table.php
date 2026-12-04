<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacie_id')->constrained('pharmacies')->cascadeOnDelete();
            $table->foreignId('medicament_id')->constrained('medicaments')->cascadeOnDelete();
            $table->unsignedInteger('prix_unitaire');            // en FCFA (pas de centimes)
            $table->unsignedInteger('quantite')->default(0);
            $table->enum('statut', ['ok', 'limite', 'rupture'])->default('ok');
            $table->timestamps();

            // Une pharmacie n'a qu'une seule ligne de stock par médicament
            $table->unique(['pharmacie_id', 'medicament_id']);
            $table->index(['medicament_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};

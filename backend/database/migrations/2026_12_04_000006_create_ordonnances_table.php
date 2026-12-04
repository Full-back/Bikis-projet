<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historique des ordonnances du client.
     * On garde seulement la liste des médicaments lus (pas la photo :
     * donnée de santé sensible, et inutile pour relancer une recherche).
     */
    public function up(): void
    {
        Schema::create('ordonnances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('titre', 120)->nullable();   // ex : "Ordonnance du Dr Ngoma"
            $table->string('medecin', 120)->nullable();
            $table->enum('statut', ['en_cours', 'terminee'])->default('en_cours');
            // [{ "nom": "Amoxicilline", "dosage": "500 mg", "quantite": 1, "posologie": "...", "medicamentId": "amoxicilline" }]
            $table->json('medicaments');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        // Lien facultatif réservation -> ordonnance (réservation faite depuis un scan)
        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('ordonnance_id')->nullable()->after('pharmacie_id')->constrained('ordonnances')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ordonnance_id');
        });
        Schema::dropIfExists('ordonnances');
    }
};

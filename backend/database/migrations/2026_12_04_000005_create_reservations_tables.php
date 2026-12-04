<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pharmacie_id')->constrained('pharmacies');
            // attente -> acceptee -> prete -> recuperee   (ou annulee / refusee / expiree)
            $table->enum('statut', ['attente', 'acceptee', 'prete', 'recuperee', 'annulee', 'refusee', 'expiree'])
                ->default('attente');
            $table->unsignedInteger('total');               // FCFA, calculé par le serveur
            $table->string('code_retrait', 6)->unique();     // à montrer au comptoir
            $table->timestamp('delai_retrait')->nullable();  // date limite pour récupérer
            $table->string('motif_refus')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'statut']);
        });

        // Médicaments réservés : nom et prix figés au moment de la réservation
        Schema::create('reservation_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medicament_id')->constrained('medicaments');
            $table->string('nom');
            $table->string('dosage')->nullable();
            $table->unsignedSmallInteger('quantite');
            $table->unsignedInteger('prix_unitaire');
        });

        // Chaque changement de statut, pour la frise "Suivi"
        Schema::create('reservation_historique', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->string('statut');
            $table->timestamp('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_historique');
        Schema::dropIfExists('reservation_lignes');
        Schema::dropIfExists('reservations');
    }
};

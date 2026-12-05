<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Espace administrateur :
     *  - statut des pharmacies (en attente de validation / active / suspendue)
     *  - suspension et autorisations des comptes
     *  - journal des activités
     *  - paramètres généraux de la plateforme
     */
    public function up(): void
    {
        Schema::table('pharmacies', function (Blueprint $table) {
            // Les pharmacies déjà créées restent actives
            $table->string('statut', 20)->default('active')->after('actif'); // en_attente | active | suspendue
            $table->string('motif_suspension', 255)->nullable()->after('statut');
            $table->timestamp('validee_le')->nullable()->after('motif_suspension');
            $table->index('statut');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('actif')->default(true)->after('pharmacie_id');
            $table->string('motif_suspension', 255)->nullable()->after('actif');
            $table->json('permissions')->nullable()->after('motif_suspension'); // admins : ["pharmacies", ...] ou ["*"]
            $table->timestamp('derniere_connexion')->nullable()->after('permissions');
            $table->index('role');
        });

        Schema::create('activites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // auteur (null = système)
            $table->string('action', 60);            // ex : "pharmacie.suspendue"
            $table->string('cible_type', 40)->nullable();
            $table->unsignedBigInteger('cible_id')->nullable();
            $table->string('description', 255);      // phrase lisible
            $table->json('details')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['action', 'created_at']);
            $table->index(['cible_type', 'cible_id']);
            $table->index('created_at');
        });

        Schema::create('parametres', function (Blueprint $table) {
            $table->string('cle', 60)->primary();
            $table->text('valeur')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parametres');
        Schema::dropIfExists('activites');
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['actif', 'motif_suspension', 'permissions', 'derniere_connexion']);
        });
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->dropIndex(['statut']);
            $table->dropColumn(['statut', 'motif_suspension', 'validee_le']);
        });
    }
};

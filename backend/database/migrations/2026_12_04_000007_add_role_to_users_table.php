<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Comptes pharmaciens : un compte "pharmacien" est rattaché à UNE pharmacie.
     * Ces colonnes ne sont jamais remplies depuis une requête (pas dans $fillable) :
     * seule la commande `php artisan bikis:pharmacien` peut créer un pharmacien.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('client')->after('password');
            $table->foreignId('pharmacie_id')->nullable()->after('role')->constrained('pharmacies')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pharmacie_id');
            $table->dropColumn('role');
        });
    }
};

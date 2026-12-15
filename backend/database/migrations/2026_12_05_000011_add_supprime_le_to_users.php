<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Compte supprimé par un administrateur mais conservé (anonymisé) parce qu'il a des
 * réservations : l'historique et les statistiques des pharmacies restent justes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('supprime_le')->nullable()->index()->after('actif');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('supprime_le');
        });
    }
};

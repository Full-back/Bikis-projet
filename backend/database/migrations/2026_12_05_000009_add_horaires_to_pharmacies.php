<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Horaires par jour de la semaine :
 * {"1": {"ouverture": "08:00", "fermeture": "20:00"}, ..., "7": null}   (1 = lundi, 7 = dimanche, null = fermé)
 * Les anciennes colonnes heure_ouverture / heure_fermeture restent comme repli (même horaire tous les jours).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->json('horaires')->nullable()->after('heure_fermeture');
        });
    }

    public function down(): void
    {
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->dropColumn('horaires');
        });
    }
};

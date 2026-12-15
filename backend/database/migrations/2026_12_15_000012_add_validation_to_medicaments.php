<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Médicaments proposés par les pharmacies (import Excel) :
 * visibles dans le stock de la pharmacie tout de suite, mais cachés aux clients
 * tant qu'un administrateur ne les a pas validés.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicaments', function (Blueprint $table) {
            $table->boolean('valide')->default(true)->after('ordonnance_requise');
            $table->foreignId('propose_par')->nullable()->after('valide')->constrained('pharmacies')->nullOnDelete();
            $table->index('valide');
        });
    }

    public function down(): void
    {
        Schema::table('medicaments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('propose_par');
            $table->dropIndex(['valide']);
            $table->dropColumn('valide');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicaments', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();              // identifiant lisible, ex : "paracetamol"
            $table->string('code_barre')->nullable()->unique(); // code EAN scanné sur la boîte
            $table->string('nom');                         // nom commercial, ex : "Doliprane"
            $table->string('dci');                         // molécule, ex : "Paracétamol"
            $table->string('dosage')->nullable();          // ex : "500 mg"
            $table->string('forme')->nullable();           // ex : "Comprimé"
            $table->string('conditionnement')->nullable(); // ex : "Boîte de 16 comprimés"
            $table->string('laboratoire')->nullable();
            $table->boolean('ordonnance_requise')->default(false);
            $table->timestamps();

            $table->index('dci');
        });

        // Table pivot : un médicament peut avoir plusieurs alternatives (génériques, etc.)
        Schema::create('medicament_alternatives', function (Blueprint $table) {
            $table->foreignId('medicament_id')->constrained('medicaments')->cascadeOnDelete();
            $table->foreignId('alternative_id')->constrained('medicaments')->cascadeOnDelete();
            $table->primary(['medicament_id', 'alternative_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicament_alternatives');
        Schema::dropIfExists('medicaments');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicament_alias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicament_id')->constrained('medicaments')->cascadeOnDelete();
            $table->string('alias');            // tel qu'écrit, ex : "Paracétamol 500"
            $table->string('alias_normalise');  // sans accents/majuscules, ex : "paracetamol 500"
            $table->timestamps();

            $table->unique(['medicament_id', 'alias_normalise']);
            $table->index('alias_normalise');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicament_alias');
    }
};

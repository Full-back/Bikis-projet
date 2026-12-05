<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Abonnements aux notifications push : un par appareil / navigateur d'un compte.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_abonnements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('endpoint');
            $table->char('endpoint_hash', 64)->unique(); // l'URL est trop longue pour un index : on indexe son empreinte
            $table->string('p256dh');
            $table->string('auth');
            $table->string('appareil', 120)->nullable();
            $table->timestamp('derniere_utilisation')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_abonnements');
    }
};

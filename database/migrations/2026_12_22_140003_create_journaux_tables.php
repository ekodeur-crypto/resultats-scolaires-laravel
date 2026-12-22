<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Journal d'audit (RB-AUD-001 à 005) et journal des connexions. Lecture seule une fois écrits.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journaux_audit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->dateTime('date')->index();
            $table->string('operation')->index();
            $table->string('ressource')->index();
            $table->json('ancienne_valeur')->nullable();
            $table->json('nouvelle_valeur')->nullable();
            $table->text('motif')->nullable();
            $table->string('resultat', 30);
            $table->timestamps();
        });

        Schema::create('journaux_connexions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->dateTime('date')->index();
            $table->string('identifiant_saisi');
            $table->string('evenement', 40);
            $table->string('adresse_ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journaux_connexions');
        Schema::dropIfExists('journaux_audit');
    }
};

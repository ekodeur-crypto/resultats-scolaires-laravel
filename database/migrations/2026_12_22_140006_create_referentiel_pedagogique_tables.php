<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Référentiel permanent : cycles, niveaux, séries, classes et matières (F-PED, MCD H4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cycles', function (Blueprint $table) {
            $table->id();
            $table->string('libelle')->unique();
            $table->unsignedSmallInteger('ordre');
            $table->timestamps();
        });

        Schema::create('niveaux', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cycle_id')->constrained()->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('libelle');
            $table->unsignedSmallInteger('ordre');
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('series', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('libelle');
            $table->string('nature', 20)->default('serie');
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('niveaux_series', function (Blueprint $table) {
            $table->foreignId('niveau_id')->constrained('niveaux')->restrictOnDelete();
            $table->foreignId('serie_id')->constrained('series')->restrictOnDelete();
            $table->primary(['niveau_id', 'serie_id']);
        });

        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('niveau_id')->constrained('niveaux')->restrictOnDelete();
            $table->foreignId('serie_id')->nullable()->constrained('series')->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('nom');
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('matieres', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('libelle');
            $table->string('libelle_court', 50)->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matieres');
        Schema::dropIfExists('classes');
        Schema::dropIfExists('niveaux_series');
        Schema::dropIfExists('series');
        Schema::dropIfExists('niveaux');
        Schema::dropIfExists('cycles');
    }
};

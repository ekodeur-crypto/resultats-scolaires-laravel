<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Années scolaires, périodes et opérations (F-ANN, RB-ANN-001 à 007).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('annees_scolaires', function (Blueprint $table) {
            $table->id();
            $table->string('intitule', 20)->unique();
            $table->date('date_debut');
            $table->date('date_fin');
            $table->string('statut', 30)->default('en_preparation');
            $table->boolean('est_courante')->default(false);
            $table->timestamps();

            // Une seule année courante : les autres lignes valent NULL.
            $table->unsignedTinyInteger('verrou_courante')->nullable()
                ->virtualAs('CASE WHEN est_courante = 1 THEN 1 END')->unique();
        });

        Schema::create('operations_annees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('operation', 30);
            $table->string('statut_avant', 30);
            $table->string('statut_apres', 30);
            $table->text('motif')->nullable();
            $table->json('anomalies')->nullable();
            $table->dateTime('effectuee_le');
            $table->timestamps();
        });

        Schema::create('periodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->restrictOnDelete();
            $table->string('type', 20)->default('trimestre');
            $table->unsignedTinyInteger('numero');
            $table->string('libelle');
            $table->date('date_debut');
            $table->date('date_fin');
            $table->timestamps();

            $table->unique(['annee_scolaire_id', 'type', 'numero']);
        });

        Schema::create('reprises_configuration', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained('annees_scolaires')->restrictOnDelete();
            $table->foreignId('cible_id')->constrained('annees_scolaires')->restrictOnDelete();
            $table->json('elements');
            $table->string('statut', 30)->default('preparee');
            $table->timestamp('validee_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reprises_configuration');
        Schema::dropIfExists('periodes');
        Schema::dropIfExists('operations_annees');
        Schema::dropIfExists('annees_scolaires');
    }
};

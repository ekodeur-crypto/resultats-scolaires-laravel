<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inscriptions annuelles et parcours de l'élève (F-ELE, RB-ELE-003 à 010, MCD H7).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eleve_id')->constrained('eleves')->restrictOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->restrictOnDelete();
            $table->foreignId('classe_annuelle_id')->nullable();
            $table->string('type', 30);
            $table->string('statut', 30)->default('en_preparation')->index();
            $table->date('date_inscription');
            $table->date('date_effet');
            $table->text('decision_administrative')->nullable();
            $table->timestamp('validee_le')->nullable();
            $table->timestamps();

            // La classe doit appartenir à la même année : contrôlé par la base (RB-ANN-001).
            $table->foreign(['classe_annuelle_id', 'annee_scolaire_id'], 'inscriptions_classe_annee_foreign')
                ->references(['id', 'annee_scolaire_id'])->on('classes_annuelles')->restrictOnDelete();

            // Une inscription par élève et par année ; une inscription annulée ne bloque pas la suivante.
            $table->unsignedBigInteger('verrou_eleve')->nullable()
                ->virtualAs("CASE WHEN statut <> 'annulee' THEN eleve_id END");
            $table->unique(['annee_scolaire_id', 'verrou_eleve']);
        });

        Schema::create('changements_classe', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscription_id')->constrained()->restrictOnDelete();
            $table->foreignId('ancienne_id')->constrained('classes_annuelles')->restrictOnDelete();
            $table->foreignId('nouvelle_id')->constrained('classes_annuelles')->restrictOnDelete();
            $table->date('date_effet');
            $table->text('motif');
            $table->string('mode', 20);
            $table->string('statut', 20)->default('demande');
            $table->timestamp('traite_le')->nullable();
            $table->timestamps();
        });

        Schema::create('departs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscription_id')->unique()->constrained()->restrictOnDelete();
            $table->date('date');
            $table->text('motif');
            $table->string('situation_administrative')->nullable();
            $table->timestamps();
        });

        Schema::create('resultats_anterieurs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscription_id')->constrained()->restrictOnDelete();
            $table->foreignId('matiere_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('etablissement_origine');
            $table->string('periode_origine');
            $table->string('matiere_origine');
            $table->string('nature', 30);
            $table->decimal('valeur', 6, 3)->nullable();
            $table->decimal('note_maximale', 5, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resultats_anterieurs');
        Schema::dropIfExists('departs');
        Schema::dropIfExists('changements_classe');
        Schema::dropIfExists('inscriptions');
    }
};

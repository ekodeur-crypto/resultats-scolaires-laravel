<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Notes, corrections, anomalies et appréciations (décision 0011). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('epreuves_classes', function (Blueprint $table) {
            // Feuille de notes d'une classe pour une épreuve (F-NOT-007).
            $table->string('statut_saisie', 20)->default('saisie');
        });

        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participation_epreuve_id')->unique()->constrained('participations_epreuves')->restrictOnDelete();
            // Dans le barème de l'épreuve (RB-NOT-002). Vide : note manquante, jamais zéro (RB-NOT-004).
            $table->decimal('valeur', 5, 2)->nullable();
            $table->boolean('hors_bareme')->default(false);
            $table->foreignId('auteur_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('saisie_le');
            $table->timestamps();
        });

        Schema::create('corrections_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('note_id')->constrained('notes')->restrictOnDelete();
            $table->decimal('ancienne_valeur', 5, 2)->nullable();
            $table->decimal('nouvelle_valeur', 5, 2);
            $table->foreignId('ancien_auteur_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('motif');
            $table->foreignId('auteur_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('effectuee_le');
            $table->timestamps();
        });

        Schema::create('operations_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('epreuve_classe_id')->constrained('epreuves_classes')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('operation', 60);
            $table->string('statut_avant', 20);
            $table->string('statut_apres', 20);
            $table->text('motif')->nullable();
            $table->unsignedSmallInteger('manquantes')->default(0);
            $table->dateTime('effectuee_le');
            $table->timestamps();
        });

        Schema::create('anomalies_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('epreuve_classe_id')->constrained('epreuves_classes')->restrictOnDelete();
            $table->foreignId('participation_epreuve_id')->nullable()->constrained('participations_epreuves')->restrictOnDelete();
            $table->text('description');
            $table->foreignId('signalee_par_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('traitee_le')->nullable();
            $table->foreignId('traitee_par_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('reponse')->nullable();
            $table->timestamps();
        });

        Schema::create('appreciations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscription_id');
            $table->foreignId('periode_id');
            $table->foreignId('annee_scolaire_id');
            // Vide : appréciation générale du trimestre (RB-NOT-012).
            $table->foreignId('matiere_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('cle_matiere')->virtualAs('COALESCE(matiere_id, 0)');
            $table->string('texte');
            $table->foreignId('auteur_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['inscription_id', 'periode_id', 'cle_matiere'], 'appreciations_unique');
            $table->foreign(['inscription_id', 'annee_scolaire_id'], 'appreciations_inscription_annee_foreign')
                ->references(['id', 'annee_scolaire_id'])->on('inscriptions')->restrictOnDelete();
            $table->foreign(['periode_id', 'annee_scolaire_id'], 'appreciations_periode_annee_foreign')
                ->references(['id', 'annee_scolaire_id'])->on('periodes')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['appreciations', 'anomalies_notes', 'operations_notes', 'corrections_notes', 'notes'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('epreuves_classes', fn (Blueprint $table) => $table->dropColumn('statut_saisie'));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Participants, présences et historique des examens (F-EXA-004, F-EXA-007, RB-EXA-004, RB-EXA-008), et périmètre
 * « examen » (MP-001 § 5.1).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examen_id');
            $table->foreignId('inscription_id');
            $table->foreignId('annee_scolaire_id');
            // Classe au moment de l'examen : un changement de classe ne la modifie plus (RB-ELE-007).
            $table->foreignId('classe_annuelle_id');
            $table->string('origine', 20);
            $table->string('statut', 20)->default('active');
            $table->text('motif')->nullable();
            $table->timestamps();

            $table->unique(['examen_id', 'inscription_id']);
            $table->unique(['id', 'examen_id', 'classe_annuelle_id'], 'participations_cible_unique');
            $table->foreign(['examen_id', 'classe_annuelle_id'], 'participations_classe_foreign')
                ->references(['examen_id', 'classe_annuelle_id'])->on('examens_classes')->restrictOnDelete();
            $table->foreign(['examen_id', 'annee_scolaire_id'], 'participations_examen_annee_foreign')
                ->references(['id', 'annee_scolaire_id'])->on('examens')->restrictOnDelete();
            $table->foreign(['inscription_id', 'annee_scolaire_id'], 'participations_inscription_annee_foreign')
                ->references(['id', 'annee_scolaire_id'])->on('inscriptions')->restrictOnDelete();
        });

        Schema::create('participations_epreuves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participation_id');
            $table->foreignId('epreuve_classe_id');
            $table->foreignId('examen_id');
            $table->foreignId('classe_annuelle_id');
            // Vide : la présence n'est pas encore relevée. Ce n'est ni une absence ni un zéro (RB-NOT-004).
            $table->string('statut', 30)->nullable();
            $table->text('justification')->nullable();
            $table->timestamps();

            $table->unique(['participation_id', 'epreuve_classe_id'], 'participations_epreuves_unique');
            $table->foreign(['participation_id', 'examen_id', 'classe_annuelle_id'], 'participations_epreuves_participation_foreign')
                ->references(['id', 'examen_id', 'classe_annuelle_id'])->on('participations')->restrictOnDelete();
            $table->foreign(['epreuve_classe_id', 'examen_id', 'classe_annuelle_id'], 'participations_epreuves_epreuve_foreign')
                ->references(['id', 'examen_id', 'classe_annuelle_id'])->on('epreuves_classes')->restrictOnDelete();
        });

        Schema::create('operations_examens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examen_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('operation', 60);
            $table->string('statut_avant', 20)->nullable();
            $table->string('statut_apres', 20);
            $table->text('motif')->nullable();
            $table->json('changements')->nullable();
            $table->dateTime('effectuee_le');
            $table->timestamps();
        });

        Schema::table('perimetres', function (Blueprint $table) {
            $table->foreignId('examen_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('perimetres', fn (Blueprint $table) => $table->dropConstrainedForeignId('examen_id'));
        Schema::dropIfExists('operations_examens');
        Schema::dropIfExists('participations_epreuves');
        Schema::dropIfExists('participations');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Examens et leur configuration conservée (F-EXA-001 à 003, F-EXA-006, RB-EXA-001 à 007, décision 0010).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Cibles des clés étrangères composées (ligne, année).
        Schema::table('periodes', fn (Blueprint $table) => $table->unique(['id', 'annee_scolaire_id']));
        Schema::table('inscriptions', fn (Blueprint $table) => $table->unique(['id', 'annee_scolaire_id']));

        Schema::create('types_examens', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('libelle')->unique();
            $table->decimal('coefficient_defaut', 5, 2)->default(1);
            $table->string('regle_rattrapage_defaut', 30)->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('examens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->restrictOnDelete();
            $table->foreignId('periode_id');
            $table->foreignId('type_examen_id')->constrained('types_examens')->restrictOnDelete();
            $table->string('code', 30);
            $table->string('intitule');
            $table->date('date_debut');
            $table->date('date_fin');
            $table->string('statut', 20)->default('brouillon')->index();
            $table->decimal('coefficient', 5, 2)->default(1);
            // Copie des règles de notation : la configuration générale peut changer, pas l'examen (RB-EXA-007).
            $table->decimal('base_commune', 5, 2);
            $table->string('regle_absence_justifiee', 30);
            $table->string('regle_absence_injustifiee', 30);
            $table->string('regle_dispense', 30);
            $table->string('regle_non_evalue', 30);
            $table->string('note_hors_bareme', 30);
            $table->string('regle_rattrapage', 30)->nullable();
            $table->foreignId('parametres_notation_id')->constrained('parametres_notation')->restrictOnDelete();
            $table->foreignId('parametres_calcul_id')->nullable()->constrained('parametres_calcul')->restrictOnDelete();
            $table->timestamp('configuration_validee_le')->nullable();
            $table->foreignId('configuration_validee_par_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['annee_scolaire_id', 'code']);
            $table->unique(['id', 'annee_scolaire_id']);
            $table->foreign(['periode_id', 'annee_scolaire_id'], 'examens_periode_annee_foreign')
                ->references(['id', 'annee_scolaire_id'])->on('periodes')->restrictOnDelete();
        });

        Schema::create('examens_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examen_id');
            $table->foreignId('classe_annuelle_id');
            $table->foreignId('annee_scolaire_id');
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['examen_id', 'classe_annuelle_id']);
            $table->foreign(['examen_id', 'annee_scolaire_id'], 'examens_classes_examen_annee_foreign')
                ->references(['id', 'annee_scolaire_id'])->on('examens')->restrictOnDelete();
            $table->foreign(['classe_annuelle_id', 'annee_scolaire_id'], 'examens_classes_classe_annee_foreign')
                ->references(['id', 'annee_scolaire_id'])->on('classes_annuelles')->restrictOnDelete();
        });

        Schema::create('examens_matieres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examen_id');
            $table->foreignId('classe_annuelle_id');
            $table->foreignId('matiere_id')->constrained()->restrictOnDelete();
            // Vide tant qu'aucun coefficient n'est fixé : jamais une valeur inventée. Exigé à la validation.
            $table->decimal('coefficient', 5, 2)->nullable();
            $table->boolean('obligatoire')->default(true);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['examen_id', 'classe_annuelle_id', 'matiere_id'], 'examens_matieres_unique');
            $table->foreign(['examen_id', 'classe_annuelle_id'], 'examens_matieres_classe_foreign')
                ->references(['examen_id', 'classe_annuelle_id'])->on('examens_classes')->restrictOnDelete();
        });

        Schema::create('sessions_examens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examen_id')->constrained()->restrictOnDelete();
            $table->string('libelle');
            $table->date('date');
            $table->time('heure_debut')->nullable();
            $table->time('heure_fin')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['id', 'examen_id']);
        });

        Schema::create('epreuves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examen_id')->constrained()->restrictOnDelete();
            $table->foreignId('session_examen_id')->nullable();
            $table->foreignId('matiere_id')->constrained()->restrictOnDelete();
            // Rempli : cette épreuve est un rattrapage (RB-EXA-006).
            $table->foreignId('epreuve_initiale_id')->nullable();
            $table->string('libelle');
            $table->string('nature', 20)->default('ecrit');
            $table->date('date')->nullable();
            $table->time('heure_debut')->nullable();
            $table->unsignedSmallInteger('duree_minutes')->nullable();
            $table->text('consignes')->nullable();
            // Barème d'origine, et ses valeurs copiées (RB-NOT-002).
            $table->foreignId('bareme_id')->constrained()->restrictOnDelete();
            $table->decimal('note_minimale', 5, 2);
            $table->decimal('note_maximale', 5, 2);
            $table->decimal('pas', 4, 2)->nullable();
            $table->decimal('poids', 5, 2)->default(1);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['id', 'examen_id', 'matiere_id']);
            $table->foreign(['session_examen_id', 'examen_id'], 'epreuves_session_foreign')
                ->references(['id', 'examen_id'])->on('sessions_examens')->restrictOnDelete();
            $table->foreign(['epreuve_initiale_id', 'examen_id', 'matiere_id'], 'epreuves_initiale_foreign')
                ->references(['id', 'examen_id', 'matiere_id'])->on('epreuves')->restrictOnDelete();
        });

        Schema::create('epreuves_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('epreuve_id');
            $table->foreignId('examen_id');
            $table->foreignId('classe_annuelle_id');
            $table->foreignId('matiere_id');
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['epreuve_id', 'classe_annuelle_id']);
            $table->unique(['id', 'examen_id', 'classe_annuelle_id'], 'epreuves_classes_cible_unique');
            $table->foreign(['epreuve_id', 'examen_id', 'matiere_id'], 'epreuves_classes_epreuve_foreign')
                ->references(['id', 'examen_id', 'matiere_id'])->on('epreuves')->restrictOnDelete();
            // Une classe ne passe qu'une matière prévue pour elle dans cet examen.
            $table->foreign(['examen_id', 'classe_annuelle_id', 'matiere_id'], 'epreuves_classes_matiere_foreign')
                ->references(['examen_id', 'classe_annuelle_id', 'matiere_id'])->on('examens_matieres')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['epreuves_classes', 'epreuves', 'sessions_examens', 'examens_matieres', 'examens_classes', 'examens', 'types_examens'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('inscriptions', fn (Blueprint $table) => $table->dropUnique(['id', 'annee_scolaire_id']));
        Schema::table('periodes', fn (Blueprint $table) => $table->dropUnique(['id', 'annee_scolaire_id']));
    }
};

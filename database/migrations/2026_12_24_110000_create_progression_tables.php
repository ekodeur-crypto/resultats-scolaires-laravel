<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Règles de progression configurables, délibérations et décisions (décision 0013). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('types_decisions', function (Blueprint $table) {
            $table->id();
            $table->string('libelle', 120)->unique();
            $table->string('effet', 30);
            $table->boolean('justification_obligatoire')->default(false);
            $table->unsignedSmallInteger('ordre')->default(1);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('versions_progression', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('version')->unique();
            $table->string('valeur_comparee', 20);
            $table->boolean('est_courante')->default(false);
            $table->timestamp('validee_le')->nullable();
            $table->foreignId('validee_par_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            // Une seule version courante : les autres lignes valent NULL.
            $table->unsignedTinyInteger('verrou_courante')->nullable()
                ->virtualAs('CASE WHEN est_courante = 1 THEN 1 END')->unique();
        });

        Schema::create('regles_progression', function (Blueprint $table) {
            $table->id();
            $table->foreignId('version_progression_id')->constrained('versions_progression')->restrictOnDelete();
            $table->unsignedSmallInteger('ordre');
            // Vide : toute l'école, ou toutes les séries du niveau.
            $table->foreignId('niveau_id')->nullable()->constrained('niveaux')->restrictOnDelete();
            $table->foreignId('serie_id')->nullable()->constrained('series')->restrictOnDelete();
            $table->foreignId('type_decision_id')->constrained('types_decisions')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['version_progression_id', 'ordre']);
        });

        Schema::create('conditions_progression', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regle_progression_id')->constrained('regles_progression')->restrictOnDelete();
            $table->string('mesure', 30);
            $table->foreignId('matiere_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('numero_periode')->nullable();
            // Pour « nombre de matières sous … ».
            $table->decimal('seuil', 6, 2)->nullable();
            $table->string('comparaison', 20);
            $table->decimal('valeur', 6, 2);
            $table->timestamps();
        });

        Schema::create('parcours_niveaux', function (Blueprint $table) {
            $table->id();
            $table->foreignId('version_progression_id')->constrained('versions_progression')->restrictOnDelete();
            $table->foreignId('niveau_id')->constrained('niveaux')->restrictOnDelete();
            $table->foreignId('serie_id')->nullable()->constrained('series')->restrictOnDelete();
            // Vide : fin de la scolarité dans l'établissement.
            $table->foreignId('niveau_suivant_id')->nullable()->constrained('niveaux')->restrictOnDelete();
            $table->foreignId('serie_suivante_id')->nullable()->constrained('series')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('deliberations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classe_annuelle_id')->unique()->constrained('classes_annuelles')->restrictOnDelete();
            $table->foreignId('calcul_id')->constrained()->restrictOnDelete();
            $table->foreignId('version_progression_id')->constrained('versions_progression')->restrictOnDelete();
            $table->foreignId('preparee_par_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('preparee_le');
            $table->timestamps();
        });

        Schema::create('decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deliberation_id')->constrained()->restrictOnDelete();
            $table->foreignId('inscription_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('resultat_id')->constrained('resultats')->restrictOnDelete();
            // Proposition automatique : une recommandation, gardée à côté du choix (RB-DEL-002, F-DEL-005).
            $table->foreignId('proposition_id')->nullable()->constrained('types_decisions')->restrictOnDelete();
            $table->foreignId('regle_progression_id')->nullable()->constrained('regles_progression')->restrictOnDelete();
            $table->json('explication')->nullable();
            $table->foreignId('choix_id')->nullable()->constrained('types_decisions')->restrictOnDelete();
            $table->foreignId('niveau_vise_id')->nullable()->constrained('niveaux')->restrictOnDelete();
            $table->foreignId('serie_visee_id')->nullable()->constrained('series')->restrictOnDelete();
            $table->text('motif')->nullable();
            $table->string('statut', 20)->default('proposee');
            $table->foreignId('validee_par_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('validee_le')->nullable();
            $table->timestamps();
        });

        Schema::create('operations_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('decision_id')->constrained()->restrictOnDelete();
            $table->string('type', 30);
            $table->foreignId('type_decision_id')->nullable()->constrained('types_decisions')->restrictOnDelete();
            $table->foreignId('niveau_vise_id')->nullable()->constrained('niveaux')->restrictOnDelete();
            $table->foreignId('serie_visee_id')->nullable()->constrained('series')->restrictOnDelete();
            $table->text('motif')->nullable();
            $table->foreignId('auteur_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('date');
            $table->timestamps();
        });

        Schema::table('inscriptions', function (Blueprint $table) {
            // Décision qui a préparé cette inscription (RB-DEL-008).
            $table->foreignId('decision_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('inscriptions', function (Blueprint $table) {
            $table->dropForeign(['decision_id']);
            $table->dropColumn('decision_id');
        });

        foreach (['operations_decisions', 'decisions', 'deliberations', 'parcours_niveaux', 'conditions_progression', 'regles_progression', 'versions_progression', 'types_decisions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

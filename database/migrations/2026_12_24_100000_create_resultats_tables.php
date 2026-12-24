<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Calculs, résultats et classements (décision 0012). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parametres_calcul', function (Blueprint $table) {
            // Poids de chaque période dans l'année, par numéro (F-CAL-008). Vide : toutes comptent autant.
            $table->json('poids_periodes')->nullable();
        });

        Schema::create('calculs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annee_scolaire_id');
            $table->foreignId('classe_annuelle_id');
            $table->string('portee', 20);
            $table->foreignId('examen_id')->nullable();
            $table->foreignId('periode_id')->nullable();
            $table->unsignedInteger('version');
            $table->string('statut', 20)->default('provisoire');
            $table->foreignId('parametres_calcul_id')->constrained('parametres_calcul')->restrictOnDelete();
            $table->decimal('base_commune', 5, 2);
            // Résumé des données utilisées : s'il change, le calcul est à refaire (RB-CAL-012).
            $table->char('empreinte', 64);
            $table->text('motif')->nullable();
            $table->foreignId('calcule_par_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('calcule_le');
            $table->text('motif_validation')->nullable();
            $table->foreignId('valide_par_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('valide_le')->nullable();
            $table->unsignedBigInteger('cle_examen')->virtualAs('COALESCE(examen_id, 0)');
            $table->unsignedBigInteger('cle_periode')->virtualAs('COALESCE(periode_id, 0)');
            $table->timestamps();

            $table->unique(['classe_annuelle_id', 'portee', 'cle_examen', 'cle_periode', 'version'], 'calculs_version_unique');
            $table->foreign(['classe_annuelle_id', 'annee_scolaire_id'], 'calculs_classe_annee_foreign')
                ->references(['id', 'annee_scolaire_id'])->on('classes_annuelles')->restrictOnDelete();
            $table->foreign(['examen_id', 'annee_scolaire_id'], 'calculs_examen_annee_foreign')
                ->references(['id', 'annee_scolaire_id'])->on('examens')->restrictOnDelete();
            $table->foreign(['periode_id', 'annee_scolaire_id'], 'calculs_periode_annee_foreign')
                ->references(['id', 'annee_scolaire_id'])->on('periodes')->restrictOnDelete();
        });

        Schema::create('resultats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calcul_id')->constrained()->restrictOnDelete();
            $table->foreignId('inscription_id')->constrained()->restrictOnDelete();
            $table->string('etat', 20);
            // Fraction exacte (« 89/7 ») ; la valeur officielle ne sert qu'à l'affichage et au rang (RB-CAL-008, RB-CAL-011).
            $table->text('moyenne_exacte')->nullable();
            $table->decimal('moyenne_officielle', 9, 4)->nullable();
            // Moyenne annuelle sans toutes les périodes.
            $table->boolean('partiel')->default(false);
            $table->timestamps();

            $table->unique(['calcul_id', 'inscription_id']);
        });

        Schema::create('resultats_matieres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resultat_id')->constrained('resultats')->restrictOnDelete();
            $table->foreignId('matiere_id')->constrained()->restrictOnDelete();
            $table->decimal('coefficient', 5, 2);
            $table->string('etat', 20);
            $table->text('moyenne_exacte')->nullable();
            $table->decimal('moyenne_officielle', 9, 4)->nullable();
            $table->timestamps();

            $table->unique(['resultat_id', 'matiere_id']);
        });

        Schema::create('notes_retenues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resultat_matiere_id')->constrained('resultats_matieres')->restrictOnDelete();
            $table->foreignId('epreuve_id')->constrained()->restrictOnDelete();
            $table->string('statut', 30)->nullable();
            $table->decimal('valeur', 5, 2)->nullable();
            $table->decimal('note_maximale', 5, 2);
            $table->decimal('poids', 5, 2);
            $table->decimal('coefficient_examen', 5, 2);
            $table->boolean('retenue')->default(false);
            $table->text('note_convertie')->nullable();
            $table->string('raison')->nullable();
            $table->timestamps();

            $table->unique(['resultat_matiere_id', 'epreuve_id']);
        });

        Schema::create('sources_resultats', function (Blueprint $table) {
            $table->id();
            // Résultat annuel, et résultat de période qui y entre.
            $table->foreignId('resultat_id')->constrained('resultats')->restrictOnDelete();
            $table->foreignId('source_id')->constrained('resultats')->restrictOnDelete();
            $table->decimal('poids', 5, 2);
            $table->timestamps();

            $table->unique(['resultat_id', 'source_id']);
        });

        Schema::create('classements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->restrictOnDelete();
            $table->string('portee', 20);
            $table->foreignId('examen_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('periode_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('perimetre', 20);
            $table->foreignId('classe_annuelle_id')->nullable()->constrained('classes_annuelles')->restrictOnDelete();
            $table->foreignId('niveau_id')->constrained('niveaux')->restrictOnDelete();
            $table->foreignId('serie_id')->nullable()->constrained('series')->restrictOnDelete();
            // Vide : moyenne générale.
            $table->foreignId('matiere_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->unsignedInteger('effectif');
            $table->foreignId('parametres_calcul_id')->constrained('parametres_calcul')->restrictOnDelete();
            $table->foreignId('genere_par_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('genere_le');
            $table->timestamps();
        });

        Schema::create('rangs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classement_id')->constrained()->restrictOnDelete();
            $table->foreignId('resultat_id')->constrained('resultats')->restrictOnDelete();
            $table->decimal('valeur', 9, 4)->nullable();
            // Vide : non classé.
            $table->unsignedInteger('rang')->nullable();
            $table->timestamps();

            $table->unique(['classement_id', 'resultat_id']);
        });
    }

    public function down(): void
    {
        foreach (['rangs', 'classements', 'sources_resultats', 'notes_retenues', 'resultats_matieres', 'resultats', 'calculs'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('parametres_calcul', fn (Blueprint $table) => $table->dropColumn('poids_periodes'));
    }
};

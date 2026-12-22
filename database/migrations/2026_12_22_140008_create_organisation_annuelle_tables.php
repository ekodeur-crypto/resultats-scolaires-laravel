<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Classes ouvertes, matières enseignées et coefficients d'une année (RB-PED-001 à 005).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classes_annuelles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classe_id')->constrained()->restrictOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->restrictOnDelete();
            $table->foreignId('niveau_id')->constrained('niveaux')->restrictOnDelete();
            $table->foreignId('serie_id')->nullable()->constrained('series')->restrictOnDelete();
            $table->foreignId('titulaire_id')->nullable()->constrained('enseignants')->restrictOnDelete();
            $table->string('libelle');
            $table->unsignedSmallInteger('effectif_maximum')->nullable();
            $table->string('statut', 20)->default('ouverte');
            $table->timestamps();

            $table->unique(['classe_id', 'annee_scolaire_id']);
            // Cible des clés étrangères composées (classe, année).
            $table->unique(['id', 'annee_scolaire_id']);
        });

        Schema::create('matieres_enseignees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->restrictOnDelete();
            $table->foreignId('matiere_id')->constrained()->restrictOnDelete();
            $table->foreignId('classe_annuelle_id')->nullable();
            $table->foreignId('niveau_id')->nullable()->constrained('niveaux')->restrictOnDelete();
            $table->foreignId('serie_id')->nullable()->constrained('series')->restrictOnDelete();
            $table->foreignId('bareme_id')->nullable()->constrained()->restrictOnDelete();
            $table->boolean('obligatoire')->default(true);
            $table->unsignedSmallInteger('ordre_affichage')->nullable();
            $table->timestamps();

            // La classe doit appartenir à la même année : contrôlé par la base (RB-ANN-001).
            $table->foreign(['classe_annuelle_id', 'annee_scolaire_id'], 'matieres_enseignees_classe_annee_foreign')
                ->references(['id', 'annee_scolaire_id'])->on('classes_annuelles')->restrictOnDelete();

            // NULL compte comme distinct dans un index unique : on le remplace par 0 pour refuser les doublons.
            $table->unsignedBigInteger('cle_classe')->virtualAs('COALESCE(classe_annuelle_id, 0)');
            $table->unsignedBigInteger('cle_niveau')->virtualAs('COALESCE(niveau_id, 0)');
            $table->unsignedBigInteger('cle_serie')->virtualAs('COALESCE(serie_id, 0)');
            $table->unique(['annee_scolaire_id', 'matiere_id', 'cle_classe', 'cle_niveau', 'cle_serie'], 'matieres_enseignees_contexte_unique');
        });

        Schema::create('coefficients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matiere_enseignee_id')->constrained('matieres_enseignees')->restrictOnDelete();
            $table->decimal('valeur', 5, 2);
            $table->date('applicable_du');
            $table->date('applicable_au')->nullable();
            $table->text('motif')->nullable();
            $table->timestamps();

            $table->unique(['matiere_enseignee_id', 'applicable_du']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coefficients');
        Schema::dropIfExists('matieres_enseignees');
        Schema::dropIfExists('classes_annuelles');
    }
};

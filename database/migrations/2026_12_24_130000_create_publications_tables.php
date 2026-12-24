<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Publications, corrections après publication et notifications (décision 0015). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->restrictOnDelete();
            $table->string('portee', 20);
            $table->foreignId('examen_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('periode_id')->nullable()->constrained()->restrictOnDelete();
            $table->boolean('avec_rang')->default(true);
            $table->boolean('avec_decision')->default(false);
            $table->foreignId('publiee_par_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('publiee_le');
            $table->timestamps();
        });

        Schema::create('publications_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->constrained()->restrictOnDelete();
            $table->foreignId('classe_annuelle_id')->constrained('classes_annuelles')->restrictOnDelete();
            $table->foreignId('calcul_id')->constrained()->restrictOnDelete();
            $table->foreignId('classement_id')->nullable()->constrained()->restrictOnDelete();
            // Vrai : seulement quelques élèves de la classe (F-PUB-005).
            $table->boolean('groupe')->default(false);
            $table->string('statut', 20)->default('publiee');
            $table->timestamps();

            $table->unique(['publication_id', 'classe_annuelle_id']);
        });

        Schema::create('resultats_publies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_classe_id')->constrained('publications_classes')->restrictOnDelete();
            $table->foreignId('inscription_id')->constrained()->restrictOnDelete();
            $table->foreignId('resultat_id')->constrained('resultats')->restrictOnDelete();
            $table->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            // Ce que la famille lit, tel que publié : rien ne change sans une nouvelle publication.
            $table->longText('contenu');
            // Faux : remplacé par une publication plus récente du même examen, trimestre ou année.
            $table->boolean('courant')->default(true);
            $table->timestamps();

            $table->unique(['publication_classe_id', 'inscription_id']);
            $table->index(['inscription_id', 'courant']);
        });

        Schema::create('operations_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_classe_id')->constrained('publications_classes')->restrictOnDelete();
            $table->string('type', 20);
            $table->text('motif')->nullable();
            $table->foreignId('auteur_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('date');
            $table->timestamps();
        });

        Schema::create('demandes_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participation_epreuve_id')->constrained('participations_epreuves')->restrictOnDelete();
            $table->decimal('ancienne_valeur', 5, 2)->nullable();
            $table->decimal('valeur_proposee', 5, 2);
            $table->text('motif');
            $table->string('statut', 20)->default('ouverte');
            $table->foreignId('demandeur_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('demandee_le');
            $table->foreignId('traitee_par_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('traitee_le')->nullable();
            $table->text('motif_refus')->nullable();
            $table->foreignId('correction_note_id')->nullable()->constrained('corrections_notes')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destinataire_id')->constrained('users')->restrictOnDelete();
            $table->string('declencheur', 40);
            $table->foreignId('eleve_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('publication_classe_id')->nullable()->constrained('publications_classes')->restrictOnDelete();
            $table->string('canal', 20);
            $table->string('titre');
            $table->string('texte');
            $table->string('etat', 20)->default('en_attente');
            $table->dateTime('envoyee_le')->nullable();
            $table->dateTime('lue_le')->nullable();
            $table->timestamps();

            $table->index(['destinataire_id', 'lue_le']);
        });
    }

    public function down(): void
    {
        foreach (['notifications', 'demandes_corrections', 'operations_publications', 'resultats_publies', 'publications_classes', 'publications'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

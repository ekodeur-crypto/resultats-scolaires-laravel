<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Bulletin de l'école et sa méthode de calcul (décision 0017). */
return new class extends Migration
{
    public function up(): void
    {
        // « Note de classe » (devoir, interrogation) ou « composition » : le bulletin les sépare.
        Schema::table('types_examens', fn (Blueprint $table) => $table->string('nature', 20)->default('composition'));
        Schema::table('examens', fn (Blueprint $table) => $table->string('nature', 20)->default('composition'));
        DB::table('types_examens')->where('code', 'DEV')->update(['nature' => 'classe']);
        DB::table('examens')->whereIn('type_examen_id', DB::table('types_examens')->where('nature', 'classe')->select('id'))->update(['nature' => 'classe']);

        // Vides : toutes les notes d'une matière comptent ensemble, sans séparer les deux natures.
        Schema::table('parametres_calcul', function (Blueprint $table) {
            $table->decimal('poids_classe', 5, 2)->nullable();
            $table->decimal('poids_composition', 5, 2)->nullable();
        });

        Schema::table('resultats_matieres', function (Blueprint $table) {
            $table->text('moyenne_classe')->nullable();
            $table->text('moyenne_composition')->nullable();
        });

        // Blocs, colonnes, groupes de matières et seuils réglés par l'école dans l'éditeur.
        Schema::table('modeles_documents', fn (Blueprint $table) => $table->json('mise_en_page')->nullable());

        Schema::create('suivis_scolaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscription_id');
            $table->foreignId('periode_id');
            $table->foreignId('annee_scolaire_id');
            // Retards, absences… et distinctions, par clé du modèle de bulletin.
            $table->json('valeurs');
            $table->json('distinctions');
            $table->foreignId('auteur_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['inscription_id', 'periode_id']);
            $table->foreign(['inscription_id', 'annee_scolaire_id'], 'suivis_inscription_annee_foreign')
                ->references(['id', 'annee_scolaire_id'])->on('inscriptions')->restrictOnDelete();
            $table->foreign(['periode_id', 'annee_scolaire_id'], 'suivis_periode_annee_foreign')
                ->references(['id', 'annee_scolaire_id'])->on('periodes')->restrictOnDelete();
        });

        Schema::table('resultats_publies', fn (Blueprint $table) => $table->foreignId('bulletin_id')->nullable()->constrained('documents')->restrictOnDelete());
    }

    public function down(): void
    {
        Schema::table('resultats_publies', fn (Blueprint $table) => $table->dropConstrainedForeignId('bulletin_id'));
        Schema::dropIfExists('suivis_scolaires');
        Schema::table('modeles_documents', fn (Blueprint $table) => $table->dropColumn('mise_en_page'));
        Schema::table('resultats_matieres', fn (Blueprint $table) => $table->dropColumn(['moyenne_classe', 'moyenne_composition']));
        Schema::table('parametres_calcul', fn (Blueprint $table) => $table->dropColumn(['poids_classe', 'poids_composition']));
        Schema::table('examens', fn (Blueprint $table) => $table->dropColumn('nature'));
        Schema::table('types_examens', fn (Blueprint $table) => $table->dropColumn('nature'));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Identité de l'établissement, barèmes et paramètres versionnés (F-CFG, RB-CFG-001 à 005).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etablissements', function (Blueprint $table) {
            $table->id();
            // Toujours 1 : la base refuse une deuxième ligne (décision 0003).
            $table->unsignedTinyInteger('verrou_unique')->default(1)->unique();
            $table->string('nom');
            $table->string('sigle')->nullable();
            $table->string('logo')->nullable();
            $table->string('adresse')->nullable();
            $table->string('telephone', 30)->nullable();
            $table->string('courriel')->nullable();
            $table->string('chef_etablissement')->nullable();
            $table->string('couleur_principale', 20)->nullable();
            $table->string('couleur_secondaire', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('baremes', function (Blueprint $table) {
            $table->id();
            $table->string('libelle')->unique();
            $table->decimal('note_minimale', 5, 2);
            $table->decimal('note_maximale', 5, 2);
            $table->decimal('pas', 4, 2)->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('parametres_notation', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('version')->unique();
            $table->decimal('base_commune', 5, 2);
            $table->string('regle_absence_justifiee', 30);
            $table->string('regle_absence_injustifiee', 30);
            $table->string('regle_dispense', 30);
            $table->string('regle_non_evalue', 30);
            $table->string('note_hors_bareme', 30);
            $table->boolean('est_courante')->default(false);
            $table->timestamp('validee_le')->nullable();
            $table->foreignId('validee_par_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            // Une seule version courante : les autres lignes valent NULL.
            $table->unsignedTinyInteger('verrou_courante')->nullable()
                ->virtualAs('CASE WHEN est_courante = 1 THEN 1 END')->unique();
        });

        Schema::create('parametres_calcul', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('version')->unique();
            $table->string('methode_moyenne_matiere', 30);
            $table->string('methode_moyenne_generale', 30);
            $table->string('mode_presentation', 30);
            $table->unsignedTinyInteger('nombre_decimales');
            $table->string('numerotation_ex_aequo', 30);
            $table->boolean('est_courante')->default(false);
            $table->timestamp('validee_le')->nullable();
            $table->foreignId('validee_par_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            // Une seule version courante : les autres lignes valent NULL.
            $table->unsignedTinyInteger('verrou_courante')->nullable()
                ->virtualAs('CASE WHEN est_courante = 1 THEN 1 END')->unique();
        });

        Schema::create('criteres_departage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parametres_calcul_id')->constrained('parametres_calcul')->restrictOnDelete();
            $table->unsignedSmallInteger('ordre');
            $table->string('critere');
            $table->string('sens', 20);
            $table->timestamps();

            $table->unique(['parametres_calcul_id', 'ordre']);
        });

        Schema::create('modeles_documents', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30)->index();
            $table->string('intitule');
            $table->string('signataire_fonction')->nullable();
            $table->string('signataire_nom')->nullable();
            $table->text('mentions')->nullable();
            $table->string('gabarit')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('parametres_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('declencheur', 40);
            $table->string('destinataire', 20);
            $table->string('canal', 20);
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->unique(['declencheur', 'destinataire', 'canal'], 'parametres_notifications_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parametres_notifications');
        Schema::dropIfExists('modeles_documents');
        Schema::dropIfExists('criteres_departage');
        Schema::dropIfExists('parametres_calcul');
        Schema::dropIfExists('parametres_notation');
        Schema::dropIfExists('baremes');
        Schema::dropIfExists('etablissements');
    }
};

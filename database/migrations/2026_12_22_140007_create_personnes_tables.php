<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fiches des élèves, parents et enseignants, reliées ou non à un compte (RB-ELE-001, RB-PAR-004).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eleves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('nom');
            $table->string('prenoms');
            $table->string('telephone', 30)->nullable();
            $table->string('courriel')->nullable();
            $table->string('adresse')->nullable();
            $table->string('matricule', 30)->unique();
            $table->date('date_naissance');
            $table->string('lieu_naissance')->nullable();
            $table->string('sexe', 1);
            $table->string('identifiant_administratif')->nullable();
            $table->string('ancien_identifiant')->nullable();
            $table->foreignId('fusionne_dans_id')->nullable()->constrained('eleves')->restrictOnDelete();
            $table->timestamps();

            // Recherche de doublons avant création (RB-ELE-002).
            $table->index(['nom', 'prenoms', 'date_naissance']);
        });

        Schema::create('parents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('nom');
            $table->string('prenoms');
            $table->string('telephone', 30)->nullable();
            $table->string('courriel')->nullable();
            $table->string('adresse')->nullable();
            $table->string('telephone_secondaire', 30)->nullable();
            $table->timestamps();

            $table->index(['nom', 'prenoms']);
        });

        Schema::create('enseignants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('nom');
            $table->string('prenoms');
            $table->string('telephone', 30)->nullable();
            $table->string('courriel')->nullable();
            $table->string('adresse')->nullable();
            $table->string('matricule', 30)->nullable()->unique();
            $table->string('statut', 30)->default('actif');
            $table->string('situation_administrative')->nullable();
            $table->timestamps();

            $table->index(['nom', 'prenoms']);
        });

        Schema::create('associations_parentales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->constrained('parents')->restrictOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->restrictOnDelete();
            $table->string('lien', 20);
            $table->boolean('contact_principal')->default(false);
            $table->string('statut', 20)->default('active');
            $table->date('debut');
            $table->date('fin')->nullable();
            $table->text('motif_fin')->nullable();
            $table->timestamps();

            // Une seule association active par couple ; les anciennes restent (RB-PAR-005).
            $table->unsignedBigInteger('verrou_active')->nullable()
                ->virtualAs("CASE WHEN statut = 'active' THEN eleve_id END");
            $table->unique(['parent_id', 'verrou_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('associations_parentales');
        Schema::dropIfExists('enseignants');
        Schema::dropIfExists('parents');
        Schema::dropIfExists('eleves');
    }
};

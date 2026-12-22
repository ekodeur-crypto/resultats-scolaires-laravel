<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Affectations et remplacements des enseignants (F-ENS, RB-ENS-001 à 006).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affectations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enseignant_id')->constrained()->restrictOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->restrictOnDelete();
            $table->foreignId('classe_annuelle_id');
            $table->foreignId('matiere_id')->constrained()->restrictOnDelete();
            $table->date('debut');
            $table->date('fin')->nullable();
            $table->string('statut', 20)->default('active');
            $table->timestamps();

            // La classe doit appartenir à la même année : contrôlé par la base (RB-ANN-001).
            $table->foreign(['classe_annuelle_id', 'annee_scolaire_id'], 'affectations_classe_annee_foreign')
                ->references(['id', 'annee_scolaire_id'])->on('classes_annuelles')->restrictOnDelete();
        });

        Schema::create('remplacements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('remplacee_id')->constrained('affectations')->restrictOnDelete();
            $table->foreignId('remplacante_id')->unique()->constrained('affectations')->restrictOnDelete();
            $table->string('nature', 20);
            $table->date('debut');
            $table->date('fin')->nullable();
            $table->text('responsabilites_transferees')->nullable();
            $table->text('motif')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remplacements');
        Schema::dropIfExists('affectations');
    }
};

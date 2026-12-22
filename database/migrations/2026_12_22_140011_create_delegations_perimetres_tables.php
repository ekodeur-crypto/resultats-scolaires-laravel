<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Délégations et périmètres (MP-001 § 4 et 5, SEC-003, SEC-008, MCD H3). La cible « examen » arrive au lot 4.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delegations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delegant_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('delegataire_id')->constrained('users')->restrictOnDelete();
            $table->text('motif');
            $table->dateTime('debut');
            $table->dateTime('fin')->nullable();
            $table->dateTime('revoquee_le')->nullable();
            $table->text('motif_revocation')->nullable();
            $table->timestamps();
        });

        Schema::create('delegations_permissions', function (Blueprint $table) {
            $table->foreignId('delegation_id')->constrained()->restrictOnDelete();
            $table->foreignId('permission_id')->constrained()->restrictOnDelete();
            $table->primary(['delegation_id', 'permission_id']);
        });

        Schema::create('perimetres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            // Porteur : un seul des trois.
            $table->foreignId('delegation_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('permission_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('role_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 30);
            // Cible : une seule, selon le type ; aucune pour l'établissement entier.
            $table->foreignId('annee_scolaire_id')->nullable()->constrained('annees_scolaires')->restrictOnDelete();
            $table->foreignId('niveau_id')->nullable()->constrained('niveaux')->restrictOnDelete();
            $table->foreignId('serie_id')->nullable()->constrained('series')->restrictOnDelete();
            $table->foreignId('classe_annuelle_id')->nullable()->constrained('classes_annuelles')->restrictOnDelete();
            $table->foreignId('matiere_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('eleve_id')->nullable()->constrained('eleves')->restrictOnDelete();
            $table->date('debut');
            $table->date('fin')->nullable();
            $table->dateTime('revoque_le')->nullable();
            $table->text('motif')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perimetres');
        Schema::dropIfExists('delegations_permissions');
        Schema::dropIfExists('delegations');
    }
};

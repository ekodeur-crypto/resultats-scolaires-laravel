<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lot 10 : réglages des statistiques et des sauvegardes, registres (décision 0016). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reglages_statistiques', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('version')->unique();
            $table->decimal('base', 6, 2)->default(20);
            $table->decimal('seuil_reussite', 6, 2)->nullable();
            $table->json('tranches');
            $table->boolean('est_courante')->default(false);
            $table->unsignedTinyInteger('unique_courante')->nullable()
                ->virtualAs('CASE WHEN est_courante = 1 THEN 1 END')->unique();
            $table->dateTime('validee_le')->nullable();
            $table->foreignId('validee_par_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('reglages_sauvegardes', function (Blueprint $table) {
            $table->id();
            $table->boolean('actives');
            $table->string('heure', 5);
            $table->unsignedSmallInteger('nombre_gardees');
            $table->json('operations');
            $table->timestamps();
        });

        Schema::create('sauvegardes', function (Blueprint $table) {
            $table->id();
            $table->dateTime('date');
            $table->string('origine', 20);
            $table->string('operation', 30)->nullable();
            $table->foreignId('auteur_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('fichier', 120)->nullable()->unique();
            $table->unsignedBigInteger('taille')->nullable();
            $table->char('empreinte', 64)->nullable();
            $table->string('etat', 20);
            $table->dateTime('controlee_le')->nullable();
            $table->string('erreur')->nullable();
            $table->dateTime('retiree_le')->nullable();
            $table->timestamps();
            $table->index(['origine', 'date']);
        });

        Schema::create('restaurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sauvegarde_id')->constrained('sauvegardes')->restrictOnDelete();
            $table->foreignId('copie_id')->nullable()->constrained('sauvegardes')->restrictOnDelete();
            $table->foreignId('auteur_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('date');
            $table->text('motif');
            $table->string('resultat', 20);
            $table->string('erreur')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['restaurations', 'sauvegardes', 'reglages_sauvegardes', 'reglages_statistiques'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

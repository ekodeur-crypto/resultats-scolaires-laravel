<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Documents officiels produits, figés et versionnés (décision 0014). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);
            $table->foreignId('inscription_id')->constrained()->restrictOnDelete();
            $table->foreignId('periode_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('resultat_id')->constrained('resultats')->restrictOnDelete();
            $table->unsignedInteger('version');
            // Texte, pas JSON : MySQL réordonne le JSON, et l'empreinte ne correspondrait plus (RB-DOC-007).
            $table->longText('contenu');
            $table->char('empreinte', 64);
            $table->foreignId('genere_par_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('genere_le');
            $table->unsignedBigInteger('cle_periode')->virtualAs('COALESCE(periode_id, 0)');
            $table->timestamps();

            $table->unique(['type', 'inscription_id', 'cle_periode', 'version'], 'documents_version_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};

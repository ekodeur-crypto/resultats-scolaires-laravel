<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Connexion par identifiant, courriel facultatif (MCD H1) et statut du compte (F-ADM-002, SEC-007).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('identifiant')->nullable()->after('id');
            $table->string('telephone', 30)->nullable()->after('email');
            $table->string('statut', 30)->default('actif')->index();
            $table->boolean('doit_changer_mot_de_passe')->default(false);
            $table->timestamp('derniere_connexion')->nullable();
            $table->string('email')->nullable()->change();
        });

        // Les comptes déjà créés se connectaient avec leur courriel : il devient leur identifiant.
        DB::table('users')->whereNull('identifiant')->update(['identifiant' => DB::raw('email')]);

        Schema::table('users', function (Blueprint $table) {
            $table->string('identifiant')->nullable(false)->change();
            $table->unique('identifiant');
        });
    }

    public function down(): void
    {
        // « email » reste facultatif : le rendre obligatoire échouerait dès qu'un compte n'en a pas.
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['identifiant']);
            $table->dropIndex(['statut']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['identifiant', 'telephone', 'statut', 'doit_changer_mot_de_passe', 'derniere_connexion']);
        });
    }
};

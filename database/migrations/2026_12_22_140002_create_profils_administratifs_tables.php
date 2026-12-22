<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Profils administratifs et versions de leurs droits (F-ADM-003, RB-ADM-005, MCD H2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->string('description')->nullable()->after('guard_name');
        });

        Schema::create('profils_administratifs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->unique()->constrained()->restrictOnDelete();
            $table->string('nom')->unique();
            $table->string('description')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('versions_profils', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profil_administratif_id')->constrained('profils_administratifs')->restrictOnDelete();
            $table->unsignedInteger('numero');
            $table->string('statut', 30)->default('brouillon');
            $table->string('motif')->nullable();
            $table->timestamp('appliquee_le')->nullable();
            $table->timestamps();

            // Vide sauf pour la version appliquée : la base refuse deux versions appliquées du même profil.
            $table->unsignedBigInteger('verrou_appliquee')->nullable()
                ->virtualAs("CASE WHEN statut = 'appliquee' THEN profil_administratif_id END")->unique();
            $table->unique(['profil_administratif_id', 'numero']);
        });

        Schema::create('versions_profils_permissions', function (Blueprint $table) {
            $table->foreignId('version_profil_id')->constrained('versions_profils')->restrictOnDelete();
            $table->foreignId('permission_id')->constrained()->restrictOnDelete();
            $table->primary(['version_profil_id', 'permission_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('versions_profils_permissions');
        Schema::dropIfExists('versions_profils');
        Schema::dropIfExists('profils_administratifs');

        Schema::table('permissions', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};

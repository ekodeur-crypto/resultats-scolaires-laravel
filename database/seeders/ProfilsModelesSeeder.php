<?php

namespace Database\Seeders;

use App\Enums\StatutVersion;
use App\Models\ProfilAdministratif;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Les six profils modèles (MP-001 § 4.2, MCD Q3), avec un brouillon vide : ils ne donnent aucun droit tant que le
 * proviseur n'a pas choisi leurs permissions (D10). Ne fait rien dès qu'un profil existe.
 */
class ProfilsModelesSeeder extends Seeder
{
    private const MODELES = [
        'Censeur' => 'Suivi pédagogique, examens, contrôle des notes, préparation des délibérations.',
        'Secrétaire' => 'Dossiers administratifs, inscriptions, documents scolaires et archives autorisées.',
        'Responsable des examens' => 'Organisation des examens, sessions, participants et suivi des saisies.',
        'Responsable pédagogique' => 'Organisation des classes, matières, affectations et suivi pédagogique.',
        'Responsable des résultats' => 'Contrôle des notes, calculs, vérification des résultats et préparation des publications.',
        'Gestionnaire documentaire' => 'Génération, organisation et archivage des documents autorisés.',
    ];

    public function run(): void
    {
        if (ProfilAdministratif::query()->exists()) {
            return;
        }

        DB::transaction(function (): void {
            foreach (self::MODELES as $nom => $description) {
                ProfilAdministratif::query()->create([
                    'role_id' => Role::create(['name' => ProfilAdministratif::PREFIXE_ROLE.Str::slug($nom), 'guard_name' => 'web'])->id,
                    'nom' => $nom,
                    'description' => $description,
                ])->versions()->create(['numero' => 1, 'statut' => StatutVersion::Brouillon]);
            }
        });
    }
}

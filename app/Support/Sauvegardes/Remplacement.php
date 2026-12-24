<?php

namespace App\Support\Sauvegardes;

use App\Enums\StatutCompte;
use Closure;
use Illuminate\Contracts\Foundation\MaintenanceMode;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

/**
 * Remplace les données par celles d'une sauvegarde, en une seule transaction : en cas d'échec, rien n'a changé (F-SAU-005).
 *
 * Les registres ne reviennent pas en arrière. Un compte créé depuis la sauvegarde reste, désactivé, pour que le journal
 * garde son auteur ; un compte coupé depuis reste coupé.
 */
final class Remplacement
{
    /** @param  bool  $toutRemplacer  registres compris : pour une plateforme réinstallée à neuf */
    public static function executer(string $chemin, bool $toutRemplacer = false): void
    {
        self::exigerMemeVersion($chemin);

        self::plateformeFermee(fn () => Schema::withoutForeignKeyConstraints(fn () => DB::transaction(function () use ($chemin, $toutRemplacer): void {
            $gardees = $toutRemplacer ? [] : Contenu::REGISTRES;
            $comptes = DB::table('users')->select(Contenu::colonnes('users'))->orderBy('id')->get()->map(fn (object $c): array => (array) $c);

            foreach (array_diff(Contenu::tables(), $gardees) as $table) {
                // DELETE et non TRUNCATE : il s'annule avec la transaction et ne réutilise pas les anciens identifiants.
                DB::table($table)->delete();
            }

            foreach (['sessions', 'password_reset_tokens', 'jobs', 'job_batches'] as $table) {
                DB::table($table)->delete();
            }

            Contenu::parcourir($chemin,
                table: function (string $table, array $colonnes, array $lignes) use ($gardees): void {
                    if (! in_array($table, $gardees, true)) {
                        DB::table($table)->insert(array_map(fn (array $l): array => array_combine($colonnes, $l), $lignes));
                    }
                },
                // Un logo présent n'est jamais écrasé : son nom est unique (RB-CFG-003).
                fichier: function (string $nom, string $contenu): void {
                    if (preg_match('#^logos/[A-Za-z0-9._-]+$#D', $nom) === 1 && ! Storage::disk('public')->exists($nom)) {
                        Storage::disk('public')->put($nom, $contenu);
                    }
                });

            if (! $toutRemplacer) {
                $comptes->each(self::reprendreCompte(...));
            }

            DB::table('users')->update(['remember_token' => null]);
        })));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** @throws RuntimeException */
    public static function exigerMemeVersion(string $chemin): void
    {
        if (Contenu::parcourir($chemin)['migrations'] !== Contenu::migrations()) {
            throw new RuntimeException('Cette sauvegarde vient d’une autre version de la plateforme : suivez la notice de restauration.');
        }
    }

    /** @param  array<string, mixed>  $compte  tel qu'il était avant la restauration */
    private static function reprendreCompte(array $compte): void
    {
        if (DB::table('users')->where('id', $compte['id'])->exists()) {
            if ($compte['statut'] !== StatutCompte::Actif->value) {
                DB::table('users')->where('id', $compte['id'])->update(['statut' => $compte['statut']]);
            }

            return;
        }

        foreach (['identifiant', 'email'] as $unique) {
            if ($compte[$unique] !== null && DB::table('users')->where($unique, $compte[$unique])->exists()) {
                $compte[$unique] = $unique === 'email' ? null : "ancien-{$compte['id']}";
            }
        }

        DB::table('users')->insert([...Arr::except($compte, 'statut'), 'statut' => $compte['statut'] === StatutCompte::Actif->value ? StatutCompte::Desactive->value : $compte['statut']]);
    }

    /** Ferme la plateforme aux autres le temps de l'opération, et la rouvre même après un arrêt brutal de PHP. */
    private static function plateformeFermee(Closure $operation): void
    {
        $mode = app(MaintenanceMode::class);

        if ($mode->active()) {
            $operation();

            return;
        }

        $rouvrir = function () use ($mode): void {
            if ($mode->active()) {
                $mode->deactivate();
            }
        };
        $finie = false;
        register_shutdown_function(function () use (&$finie, $rouvrir): void {
            $finie || $rouvrir();
        });
        set_time_limit(0);
        $mode->activate(['retry' => 60, 'status' => 503, 'except' => []]);

        try {
            $operation();
        } finally {
            $finie = true;
            $rouvrir();
        }
    }
}

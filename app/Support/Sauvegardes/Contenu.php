<?php

namespace App\Support\Sauvegardes;

use Generator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Ce que contient une sauvegarde : toutes les données de la plateforme et les logos, une valeur JSON par ligne. */
final class Contenu
{
    /** Données de passage, sans valeur scolaire. */
    public const TECHNIQUES = ['migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens', 'sqlite_sequence'];

    /** Registres qui ne reviennent jamais en arrière (RB-SAU-006, RB-AUD-003). */
    public const REGISTRES = ['journaux_audit', 'journaux_connexions', 'sauvegardes', 'restaurations'];

    private const LOGOS = 'logos';

    /** @return Generator<int, string> */
    public static function lignes(): Generator
    {
        yield self::json(['migrations' => self::migrations(), 'date' => now()->toIso8601String()]);
        $comptes = [];

        foreach (self::tables() as $table) {
            $colonnes = self::colonnes($table);
            yield self::json(['table' => $table, 'colonnes' => $colonnes]);
            $requete = DB::table($table)->select($colonnes);
            $comptes[$table] = 0;

            // Par paquets : une base entière ne tient pas en mémoire.
            foreach (in_array('id', $colonnes, true) ? $requete->lazyById(500) : $requete->cursor() as $ligne) {
                $comptes[$table]++;
                yield self::json(array_values((array) $ligne));
            }
        }

        $disque = Storage::disk('public');
        $fichiers = $disque->files(self::LOGOS);

        foreach ($fichiers as $fichier) {
            yield self::json(['fichier' => $fichier, 'contenu' => base64_encode((string) $disque->get($fichier))]);
        }

        yield self::json(['fin' => $comptes, 'fichiers' => count($fichiers)]);
    }

    /**
     * Relit une sauvegarde de bout en bout et vérifie ses comptes (RB-SAU-004).
     *
     * @param  ?callable(string, list<string>, list<list<mixed>>): void  $table  reçoit les lignes par paquets
     * @param  ?callable(string, string): void  $fichier  reçoit un logo
     * @return array{migrations: list<string>, date: string}
     */
    public static function parcourir(string $chemin, ?callable $table = null, ?callable $fichier = null): array
    {
        $entete = $fin = null;
        $courante = null;
        $colonnes = $paquet = $comptes = [];
        $fichiers = 0;
        $vider = function () use (&$courante, &$colonnes, &$paquet, $table): void {
            if ($paquet !== [] && $table !== null) {
                $table($courante, $colonnes, $paquet);
            }

            $paquet = [];
        };

        foreach (Coffre::lire($chemin) as $ligne) {
            $valeur = json_decode($ligne, true, 512, JSON_THROW_ON_ERROR);

            if ($entete === null) {
                $entete = $valeur;
            } elseif (array_is_list($valeur)) {
                $paquet[] = $valeur;
                $comptes[$courante]++;

                if (count($paquet) >= 200) {
                    $vider();
                }
            } elseif (isset($valeur['table'])) {
                $vider();
                [$courante, $colonnes] = [$valeur['table'], $valeur['colonnes']];
                $comptes[$courante] = 0;
            } elseif (isset($valeur['fichier'])) {
                $vider();
                $fichiers++;

                if ($fichier !== null) {
                    $fichier($valeur['fichier'], (string) base64_decode($valeur['contenu'], true));
                }
            } else {
                $vider();
                $fin = $valeur;
            }
        }

        if (! isset($entete['migrations'], $fin['fin']) || $fin['fin'] !== $comptes || $fin['fichiers'] !== $fichiers) {
            throw new RuntimeException('La sauvegarde ne contient pas toutes les données attendues.');
        }

        return $entete;
    }

    /** @return list<string> version de la base : ses migrations */
    public static function migrations(): array
    {
        return DB::table('migrations')->orderBy('migration')->pluck('migration')->all();
    }

    /** @return list<string> */
    public static function tables(): array
    {
        $tables = array_column(Schema::getTables(DB::connection()->getDriverName() === 'sqlite' ? 'main' : DB::connection()->getDatabaseName()), 'name');
        $tables = array_values(array_diff($tables, self::TECHNIQUES));
        sort($tables);

        return $tables;
    }

    /** @return list<string> sans les colonnes que la base calcule elle-même */
    public static function colonnes(string $table): array
    {
        return array_column(array_filter(Schema::getColumns($table), fn (array $c): bool => ($c['generation'] ?? null) === null), 'name');
    }

    private static function json(mixed $valeur): string
    {
        return json_encode($valeur, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    }
}

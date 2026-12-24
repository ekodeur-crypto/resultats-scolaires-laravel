<?php

namespace App\Support\Sauvegardes;

use App\Enums\EtatSauvegarde;
use App\Enums\OperationCritique;
use App\Enums\OrigineSauvegarde;
use App\Enums\ResultatOperation;
use App\Models\ReglageSauvegarde;
use App\Models\Sauvegarde;
use App\Models\User;
use App\Support\Audit\Journal;
use Closure;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/** Fait, relit et range les sauvegardes (F-SAU-001 à 004, F-SAU-006). */
final class Fabrique
{
    /** Ne lève jamais d'erreur : un échec est une ligne du registre, avec sa raison. À appeler hors transaction. */
    public static function creer(OrigineSauvegarde $origine, ?User $auteur = null, ?OperationCritique $operation = null): Sauvegarde
    {
        $sauvegarde = new Sauvegarde(['date' => now(), 'origine' => $origine, 'operation' => $operation, 'auteur_id' => $auteur?->id]);
        $nom = 'cs2a-'.now()->format('Y-m-d-His').'-'.Str::lower(Str::random(6)).'.sauvegarde';

        try {
            self::avecFichierTemporaire(function (string $chemin) use ($sauvegarde, $nom): void {
                // Une seule transaction : toutes les tables sont lues au même instant.
                DB::transaction(fn () => Coffre::ecrire($chemin, Contenu::lignes()));
                $flux = fopen($chemin, 'rb');

                try {
                    if (self::disque()->writeStream($nom, $flux) === false) {
                        throw new RuntimeException('La sauvegarde n’a pas pu être rangée à son emplacement.');
                    }
                } finally {
                    is_resource($flux) && fclose($flux);
                }

                $sauvegarde->fill(['fichier' => $nom, 'taille' => filesize($chemin), 'empreinte' => hash_file('sha256', $chemin)]);
            });
            // Relue depuis son emplacement, pas depuis la copie locale.
            self::relire($sauvegarde);
            $sauvegarde->fill(['etat' => EtatSauvegarde::Reussie, 'controlee_le' => now()]);
        } catch (Throwable $erreur) {
            report($erreur);
            $sauvegarde->fill(['etat' => EtatSauvegarde::Echec, 'controlee_le' => now(), 'erreur' => self::raison($erreur)]);
        }

        $sauvegarde->save();
        Journal::operation('sauvegardes.declencher', "sauvegarde:{$sauvegarde->id}", $auteur, nouvelle: array_filter([
            'origine' => $origine->value, 'operation' => $operation?->value, 'erreur' => $sauvegarde->erreur,
        ]), resultat: $sauvegarde->utilisable() ? ResultatOperation::Reussi : ResultatOperation::Echoue);

        // Pas de rangement avant une opération : elle peut avoir besoin d'une ancienne sauvegarde.
        if ($sauvegarde->utilisable() && $origine !== OrigineSauvegarde::AvantOperation) {
            self::ranger();
        }

        return $sauvegarde;
    }

    /** Relit un fichier du registre et note le résultat. */
    public static function controler(Sauvegarde $sauvegarde): bool
    {
        try {
            self::relire($sauvegarde);
            $sauvegarde->update(['etat' => EtatSauvegarde::Reussie, 'controlee_le' => now(), 'erreur' => null]);
        } catch (Throwable $erreur) {
            report($erreur);
            $sauvegarde->update(['etat' => EtatSauvegarde::Echec, 'controlee_le' => now(), 'erreur' => self::raison($erreur)]);
        }

        return $sauvegarde->utilisable();
    }

    /** Remet à sa place un fichier perdu ou retiré, à partir d'une copie gardée ailleurs. L'appelant a comparé son empreinte. */
    public static function remettre(Sauvegarde $sauvegarde, string $copie): void
    {
        $flux = fopen($copie, 'rb');

        try {
            if (self::disque()->writeStream($sauvegarde->fichier, $flux) === false) {
                throw new RuntimeException('La copie n’a pas pu être remise à son emplacement.');
            }
        } finally {
            is_resource($flux) && fclose($flux);
        }

        $sauvegarde->update(['retiree_le' => null]);
        self::controler($sauvegarde);
    }

    /**
     * Copie locale du fichier, contrôlée par son empreinte, effacée ensuite.
     *
     * @template T
     *
     * @param  Closure(string): T  $operation
     * @return T
     */
    public static function avecCopieLocale(Sauvegarde $sauvegarde, Closure $operation): mixed
    {
        return self::avecFichierTemporaire(function (string $chemin) use ($sauvegarde, $operation): mixed {
            $source = $sauvegarde->fichier !== null && self::disque()->exists($sauvegarde->fichier) ? self::disque()->readStream($sauvegarde->fichier) : null;

            if ($source === null) {
                throw new RuntimeException('Le fichier de cette sauvegarde est introuvable.');
            }

            $cible = fopen($chemin, 'wb');
            stream_copy_to_stream($source, $cible);
            fclose($cible);
            fclose($source);

            if (! hash_equals((string) $sauvegarde->empreinte, (string) hash_file('sha256', $chemin))) {
                throw new RuntimeException('Le fichier de sauvegarde a changé depuis sa création.');
            }

            return $operation($chemin);
        });
    }

    /** Raison montrée à l'écran : nos propres messages seulement, jamais une trace technique (CF-001 § 5.4). */
    public static function raison(Throwable $erreur): string
    {
        return $erreur::class === RuntimeException::class ? Str::limit($erreur->getMessage(), 250) : 'Erreur technique : voir le journal du serveur.';
    }

    /** Retire les fichiers en trop, par origine : des sauvegardes manuelles répétées n'effacent pas celles de la nuit (F-SAU-003). */
    private static function ranger(): void
    {
        $gardees = ReglageSauvegarde::actuel()->nombre_gardees;

        foreach (OrigineSauvegarde::cases() as $origine) {
            $limite = Sauvegarde::query()->where(['origine' => $origine, 'etat' => EtatSauvegarde::Reussie])->whereNull('retiree_le')
                ->orderByDesc('id')->skip($gardees - 1)->first();

            if ($limite === null) {
                continue;
            }

            foreach (Sauvegarde::query()->where('origine', $origine)->whereNull('retiree_le')->whereNotNull('fichier')->where('id', '<', $limite->id)->get() as $ancienne) {
                try {
                    self::disque()->delete($ancienne->fichier);
                    $ancienne->update(['retiree_le' => now()]);
                } catch (Throwable $erreur) {
                    report($erreur);
                }
            }
        }
    }

    private static function relire(Sauvegarde $sauvegarde): void
    {
        self::avecCopieLocale($sauvegarde, fn (string $chemin): array => Contenu::parcourir($chemin));
    }

    /**
     * @template T
     *
     * @param  Closure(string): T  $operation
     * @return T
     */
    private static function avecFichierTemporaire(Closure $operation): mixed
    {
        // Le contenu y est déjà chiffré.
        $chemin = tempnam(sys_get_temp_dir(), 'cs2a') ?: throw new RuntimeException('Aucun dossier temporaire sur ce serveur.');

        try {
            return $operation($chemin);
        } finally {
            @unlink($chemin);
        }
    }

    private static function disque(): Filesystem
    {
        return Storage::disk((string) config('sauvegardes.disque'));
    }
}

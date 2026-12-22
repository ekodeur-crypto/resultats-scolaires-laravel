<?php

namespace App\Actions\Concerns;

use App\Models\User;
use App\Support\Audit\Journal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Enregistre un élément de configuration et écrit l'ancienne et la nouvelle valeur au journal (RB-AUD-002). */
trait EnregistreAvecAudit
{
    /**
     * @param  array<string, mixed>  $donnees
     * @param  string  $operation  permission exercée, reprise au journal
     */
    private function enregistrer(User $auteur, Model $modele, array $donnees, string $operation, ?string $motif = null): void
    {
        DB::transaction(function () use ($auteur, $modele, $donnees, $operation, $motif): void {
            $existait = $modele->exists;
            // Un champ laissé vide est absent, pas un texte vide.
            $modele->fill(array_map(fn (mixed $v): mixed => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $donnees));
            $colonnes = array_keys($modele->getDirty());

            if ($colonnes === []) {
                return;
            }

            $anciennes = $existait ? Arr::only($modele->getRawOriginal(), $colonnes) : null;
            $modele->save();

            Journal::operation($operation, Str::snake(class_basename($modele)).":{$modele->getKey()}", $auteur,
                $anciennes, Arr::only($modele->getAttributes(), $colonnes), $motif);
        });
    }
}

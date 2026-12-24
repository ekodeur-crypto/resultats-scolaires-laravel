<?php

namespace App\Actions\Configuration;

use App\Models\ParametresCalcul;
use App\Models\ParametresNotation;
use App\Models\ReglageStatistiques;
use App\Models\User;
use App\Models\VersionProgression;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Met une version en vigueur et la fige. L'ancienne reste consultable, et rien de déjà calculé ne change
 * (RB-CFG-002 à 004).
 */
final class ValiderParametres
{
    public function executer(User $auteur, ParametresNotation|ParametresCalcul|VersionProgression|ReglageStatistiques $parametres): void
    {
        Autorisation::exigerPartout($auteur, $parametres instanceof VersionProgression || $parametres instanceof ReglageStatistiques ? 'configuration.modifier_parametres' : 'configuration.configurer_calcul');

        DB::transaction(function () use ($auteur, $parametres): void {
            // Toutes les versions sont verrouillées : deux validations en même temps passent l'une après l'autre.
            $versions = $parametres->newQuery()->lockForUpdate()->get();
            $version = $versions->find($parametres->getKey());

            if ($version->validee_le !== null) {
                throw ValidationException::withMessages(['version' => 'Cette version est déjà validée.']);
            }

            if ($version instanceof VersionProgression && $version->regles()->whereRelation('typeDecision', 'active', false)->exists()) {
                throw ValidationException::withMessages(['regles' => 'Une règle propose une décision désactivée.']);
            }

            $ancienne = $versions->firstWhere('est_courante', true);
            $ancienne?->update(['est_courante' => false]);
            $version->update(['est_courante' => true, 'validee_le' => now(), 'validee_par_id' => $auteur->id]);

            Journal::operation('configuration.valider_parametres', Str::snake(class_basename($version)).":{$version->getKey()}", $auteur,
                $ancienne === null ? null : ['version' => $ancienne->version], ['version' => $version->version]);
        });

        $parametres->refresh();
    }
}

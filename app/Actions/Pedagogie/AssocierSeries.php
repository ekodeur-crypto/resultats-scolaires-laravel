<?php

namespace App\Actions\Pedagogie;

use App\Models\Niveau;
use App\Models\Serie;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Choisit les séries et filières proposées dans un niveau (F-CFG-002, associations pédagogiques). */
final class AssocierSeries
{
    /** @param  list<int>  $series  identifiants ; remplace la liste actuelle */
    public function executer(User $auteur, Niveau $niveau, array $series): void
    {
        Autorisation::exigerPartout($auteur, 'configuration.configurer_series');
        Validator::make(['series' => $series], ['series' => ['array'], 'series.*' => ['integer', 'distinct', 'exists:series,id']])->validate();

        DB::transaction(function () use ($auteur, $niveau, $series): void {
            $codes = fn (): array => $niveau->series()->orderBy('code')->pluck('code')->all();
            $anciens = $codes();

            $utilisees = Serie::query()->whereNotIn('id', $series)
                ->whereHas('classes', fn ($q) => $q->where('niveau_id', $niveau->id)->where('actif', true))->pluck('code');

            if ($utilisees->isNotEmpty()) {
                throw ValidationException::withMessages(['series' => 'Des classes actives utilisent encore : '.$utilisees->implode(', ').'.']);
            }

            $niveau->series()->sync($series);
            $nouveaux = $codes();

            if ($nouveaux !== $anciens) {
                Journal::operation('configuration.configurer_series', "niveau:{$niveau->id}", $auteur, ['series' => $anciens], ['series' => $nouveaux]);
            }
        });

        $niveau->unsetRelation('series');
    }
}

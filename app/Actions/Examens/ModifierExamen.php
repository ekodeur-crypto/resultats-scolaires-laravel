<?php

namespace App\Actions\Examens;

use App\Actions\Concerns\ConstruitExamen;
use App\Enums\ActionHorsBareme;
use App\Enums\NatureExamen;
use App\Enums\RegleRattrapage;
use App\Enums\RegleStatut;
use App\Enums\StatutExamen;
use App\Models\Examen;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Change l’intitulé, les dates, le coefficient ou les règles d’un examen (F-EXA-002, RB-EXA-008). */
final class ModifierExamen
{
    use ConstruitExamen;

    private const REGLES = ['regle_absence_justifiee', 'regle_absence_injustifiee', 'regle_dispense', 'regle_non_evalue'];

    /** @param  array<string, mixed>  $donnees  seulement les champs à changer */
    public function executer(User $auteur, Examen $examen, array $donnees, ?string $motif = null): Examen
    {
        return $this->modifierExamen($auteur, $examen, 'examens.modifier', $motif, function (Examen $actuel) use ($auteur, $donnees, $motif): Examen {
            $dates = ['date_debut' => $actuel->date_debut->toDateString(), 'date_fin' => $actuel->date_fin->toDateString()];

            $valides = Validator::make($donnees + $dates, [
                'intitule' => ['sometimes', 'required', 'string', 'max:120'],
                'date_debut' => ['required', 'date_format:Y-m-d'],
                'date_fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_debut'],
                'coefficient' => ['sometimes', 'required', ...self::DECIMAL],
                'nature' => ['sometimes', 'required', Rule::enum(NatureExamen::class)],
                'note_hors_bareme' => ['sometimes', 'required', Rule::enum(ActionHorsBareme::class)],
                'regle_rattrapage' => ['sometimes', 'nullable', Rule::enum(RegleRattrapage::class)],
                ...array_fill_keys(self::REGLES, ['sometimes', 'required', Rule::enum(RegleStatut::class)]),
            ], ['coefficient.not_regex' => 'Un coefficient est supérieur à zéro.'], ['intitule' => 'intitulé'])->validate();

            $this->exigerDatesDansPeriode($actuel->periode, $valides['date_debut'], $valides['date_fin']);

            if ($actuel->statut === StatutExamen::Ouvert && $actuel->epreuves()->where('active', true)->whereNull('epreuve_initiale_id')
                ->where(fn ($q) => $q->whereDate('date', '<', $valides['date_debut'])->orWhereDate('date', '>', $valides['date_fin']))->exists()) {
                $this->refuser('date_debut', 'Une épreuve se trouve hors de ces dates.');
            }

            if (array_key_exists('regle_rattrapage', $valides) && $valides['regle_rattrapage'] === null
                && $actuel->epreuves()->where('active', true)->whereNotNull('epreuve_initiale_id')->exists()) {
                $this->refuser('regle_rattrapage', 'Un rattrapage existe déjà : gardez une règle.');
            }

            $this->changer($auteur, $actuel, self::decimales($valides, 'coefficient'), 'examens.modifier', $motif,
                ['nature', 'coefficient', 'note_hors_bareme', 'regle_rattrapage', ...self::REGLES]);

            return $actuel;
        });
    }
}

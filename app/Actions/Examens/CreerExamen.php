<?php

namespace App\Actions\Examens;

use App\Actions\Concerns\ConstruitExamen;
use App\Enums\RegleRattrapage;
use App\Models\ClasseAnnuelle;
use App\Models\Examen;
use App\Models\Periode;
use App\Models\TypeExamen;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Crée un examen en brouillon et y copie matières, coefficients et règles en vigueur (F-EXA-002, F-EXA-006, REC-010). */
final class CreerExamen
{
    use ConstruitExamen;

    /**
     * Le type donne le coefficient et la règle de rattrapage par défaut. Sans règle, pas de rattrapage.
     *
     * @param  array{intitule: string, date_debut: string, date_fin: string, classes: list<int>, matieres?: list<int>, coefficient?: string, regle_rattrapage?: ?string}  $donnees
     */
    public function executer(User $auteur, Periode $periode, TypeExamen $type, array $donnees): Examen
    {
        Autorisation::exiger($auteur, 'examens.creer');

        $valides = Validator::make($donnees, [
            'intitule' => ['required', 'string', 'max:120'],
            'date_debut' => ['required', 'date_format:Y-m-d'],
            'date_fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_debut'],
            'classes' => ['required', 'list', 'min:1'],
            'classes.*' => ['integer', 'distinct', Rule::exists(ClasseAnnuelle::class, 'id')->where('annee_scolaire_id', $periode->annee_scolaire_id)],
            'matieres' => ['sometimes', 'list', 'min:1'],
            'matieres.*' => ['integer', 'distinct'],
            'coefficient' => ['sometimes', 'required', ...self::DECIMAL],
            'regle_rattrapage' => ['sometimes', 'nullable', Rule::enum(RegleRattrapage::class)],
        ], ['coefficient.not_regex' => 'Un coefficient est supérieur à zéro.'], ['intitule' => 'intitulé'])->validate();

        $classes = ClasseAnnuelle::query()->findMany($valides['classes']);
        $classes->each(fn (ClasseAnnuelle $c) => Autorisation::exiger($auteur, 'examens.creer', $c));

        return $this->dansAnnee($periode->annee_scolaire_id, function () use ($auteur, $periode, $type, $valides, $classes): Examen {
            $type->refresh();
            $donnees = self::decimales($valides, 'coefficient') + ['coefficient' => $type->coefficient_defaut, 'regle_rattrapage' => $type->regle_rattrapage_defaut];
            unset($donnees['classes'], $donnees['matieres']);
            $matieres = isset($valides['matieres']) ? array_map(intval(...), $valides['matieres']) : null;

            return $this->construire($auteur, $periode->refresh(), $type, $donnees, $classes, $matieres);
        });
    }
}

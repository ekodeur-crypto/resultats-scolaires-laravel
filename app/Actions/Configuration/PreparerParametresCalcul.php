<?php

namespace App\Actions\Configuration;

use App\Enums\MethodeGenerale;
use App\Enums\MethodeMoyenne;
use App\Enums\ModePresentation;
use App\Enums\NumerotationRang;
use App\Enums\Sens;
use App\Models\CritereDepartage;
use App\Models\ParametresCalcul;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Prépare une nouvelle version des règles de calcul : moyennes, arrondi ou troncature, départage, ex æquo
 * (F-CFG-004, RB-CAL-001 à 015). Elle ne sert qu'après ValiderParametres (RB-CFG-004).
 */
final class PreparerParametresCalcul
{
    /** @param  array<string, mixed>  $donnees  colonnes de parametres_calcul, et « criteres » : liste ordonnée de {critere, sens} */
    public function executer(User $auteur, array $donnees): ParametresCalcul
    {
        Autorisation::exigerPartout($auteur, 'configuration.configurer_calcul');

        $valides = Validator::make($donnees, [
            'methode_moyenne_matiere' => ['required', Rule::enum(MethodeMoyenne::class)],
            'methode_moyenne_generale' => ['required', Rule::enum(MethodeGenerale::class)],
            'mode_presentation' => ['required', Rule::enum(ModePresentation::class)],
            'nombre_decimales' => ['required', 'integer', 'between:0,4'],
            'numerotation_ex_aequo' => ['required', Rule::enum(NumerotationRang::class)],
            'criteres' => ['present', 'array', 'list'],
            'criteres.*.critere' => ['required', 'string', 'max:120', 'distinct:ignore_case'],
            'criteres.*.sens' => ['required', Rule::enum(Sens::class)],
        ])->validate();

        return DB::transaction(function () use ($auteur, $valides): ParametresCalcul {
            $parametres = ParametresCalcul::query()->create([
                ...Arr::except($valides, 'criteres'),
                'version' => 1 + (int) ParametresCalcul::query()->max('version'),
            ]);

            foreach ($valides['criteres'] as $rang => $critere) {
                $parametres->criteresDepartage()->create(['ordre' => $rang + 1, ...Arr::only($critere, ['critere', 'sens'])]);
            }

            Journal::operation('configuration.configurer_calcul', "parametres_calcul:{$parametres->id}", $auteur, nouvelle: [
                ...Arr::only($parametres->getAttributes(), ['version', ...array_keys(Arr::except($valides, 'criteres'))]),
                'criteres' => $parametres->criteresDepartage()->get()->map(fn (CritereDepartage $c): string => "{$c->critere} ({$c->sens->value})")->all(),
            ]);

            return $parametres;
        });
    }
}

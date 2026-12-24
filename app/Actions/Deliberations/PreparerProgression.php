<?php

namespace App\Actions\Deliberations;

use App\Actions\Concerns\RefuseOperation;
use App\Enums\Comparaison;
use App\Enums\MesureProgression;
use App\Enums\ValeurComparee;
use App\Models\User;
use App\Models\VersionProgression;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Prépare une version des règles de passage et du parcours : tout vient de l'école, rien du code
 * (F-DEL-002, F-DEL-006, décision 0013). Elle ne sert qu'après ValiderParametres (RB-CFG-004).
 */
final class PreparerProgression
{
    use RefuseOperation;

    /**
     * @param  array<string, mixed>  $donnees  « valeur_comparee » ; « regles », dans l'ordre : {niveau_id?, serie_id?, type_decision_id,
     *                                         conditions: liste de {mesure, comparaison, valeur, matiere_id?, numero_periode?, seuil?}} ;
     *                                         « parcours » : {niveau_id, serie_id?, niveau_suivant_id?, serie_suivante_id?}, sans suite = fin de scolarité
     */
    public function executer(User $auteur, array $donnees): VersionProgression
    {
        Autorisation::exigerPartout($auteur, 'configuration.modifier_parametres');
        $nombre = ['string', 'regex:/^\d{1,4}([.,]\d{1,2})?$/D'];

        $valides = Validator::make($donnees, [
            'valeur_comparee' => ['required', Rule::enum(ValeurComparee::class)],
            'regles' => ['present', 'array', 'list', 'max:200'],
            'regles.*.niveau_id' => ['nullable', 'integer', 'exists:niveaux,id'],
            'regles.*.serie_id' => ['nullable', 'integer'],
            'regles.*.type_decision_id' => ['required', 'integer', Rule::exists('types_decisions', 'id')->where('active', true)],
            'regles.*.conditions' => ['present', 'array', 'list', 'max:20'],
            'regles.*.conditions.*.mesure' => ['required', Rule::enum(MesureProgression::class)],
            'regles.*.conditions.*.comparaison' => ['required', Rule::enum(Comparaison::class)],
            'regles.*.conditions.*.valeur' => ['required', ...$nombre],
            'regles.*.conditions.*.matiere_id' => ['nullable', 'integer', 'exists:matieres,id'],
            'regles.*.conditions.*.numero_periode' => ['nullable', 'integer', 'between:1,6'],
            'regles.*.conditions.*.seuil' => ['nullable', ...$nombre],
            'parcours' => ['present', 'array', 'list', 'max:200'],
            'parcours.*.niveau_id' => ['required', 'integer', 'exists:niveaux,id'],
            'parcours.*.serie_id' => ['nullable', 'integer'],
            'parcours.*.niveau_suivant_id' => ['nullable', 'integer', 'exists:niveaux,id'],
            'parcours.*.serie_suivante_id' => ['nullable', 'integer'],
        ])->validate();

        foreach ($valides['regles'] as $i => $regle) {
            $this->controlerSerie("regles.{$i}.serie_id", $regle['niveau_id'] ?? null, $regle['serie_id'] ?? null);

            foreach ($regle['conditions'] as $j => $condition) {
                $valides['regles'][$i]['conditions'][$j] = $this->condition("regles.{$i}.conditions.{$j}", $condition);
            }
        }

        $this->controlerParcours($valides['parcours']);

        return DB::transaction(function () use ($auteur, $valides): VersionProgression {
            $version = VersionProgression::query()->create([
                'version' => 1 + (int) VersionProgression::query()->max('version'),
                'valeur_comparee' => $valides['valeur_comparee'],
            ]);

            foreach ($valides['regles'] as $i => $regle) {
                $version->regles()->create(['ordre' => $i + 1, ...Arr::only($regle, ['niveau_id', 'serie_id', 'type_decision_id'])])
                    ->conditions()->createMany($regle['conditions']);
            }

            $version->parcours()->createMany($valides['parcours']);
            Journal::operation('configuration.modifier_parametres', "version_progression:{$version->id}", $auteur, nouvelle: ['version' => $version->version, ...$valides]);

            return $version;
        });
    }

    /**
     * Ne garde que ce qui sert à cette mesure.
     *
     * @param  array<string, mixed>  $condition
     * @return array<string, mixed>
     */
    private function condition(string $champ, array $condition): array
    {
        $mesure = MesureProgression::from($condition['mesure']);
        $precision = match ($mesure) {
            MesureProgression::MoyennePeriode => 'numero_periode',
            MesureProgression::MoyenneMatiere => 'matiere_id',
            MesureProgression::MatieresSous => 'seuil',
            default => null,
        };

        if ($precision !== null && blank($condition[$precision] ?? null)) {
            $this->refuser("{$champ}.{$precision}", "Précisez cette condition : « {$mesure->libelle()} ».");
        }

        if ($mesure === MesureProgression::AnneeIncomplete && ($condition['comparaison'] !== Comparaison::Egal->value || ! in_array($condition['valeur'], ['0', '1'], true))) {
            $this->refuser("{$champ}.valeur", 'Une année est incomplète (1) ou non (0).');
        }

        $gardee = Arr::only($condition, array_filter(['mesure', 'comparaison', 'valeur', $precision]));

        return [...$gardee, ...str_replace(',', '.', Arr::only($gardee, ['valeur', 'seuil']))];
    }

    /** @param  list<array<string, ?int>>  $parcours */
    private function controlerParcours(array $parcours): void
    {
        $vus = [];

        foreach ($parcours as $i => $suite) {
            $this->controlerSerie("parcours.{$i}.serie_id", $suite['niveau_id'], $suite['serie_id'] ?? null);
            $this->controlerSerie("parcours.{$i}.serie_suivante_id", $suite['niveau_suivant_id'] ?? null, $suite['serie_suivante_id'] ?? null);
            $depart = $suite['niveau_id'].'-'.($suite['serie_id'] ?? '');
            $arrivee = ($suite['niveau_suivant_id'] ?? 'fin').'-'.($suite['serie_suivante_id'] ?? '');

            if (in_array($arrivee, $vus[$depart] ?? [], true)) {
                $this->refuser("parcours.{$i}.niveau_suivant_id", 'Cette suite est déjà indiquée.');
            }

            $vus[$depart][] = $arrivee;

            if (count($vus[$depart]) > 1 && in_array('fin-', $vus[$depart], true)) {
                $this->refuser("parcours.{$i}.niveau_suivant_id", 'Un niveau termine la scolarité ou mène à un autre, pas les deux.');
            }
        }
    }

    private function controlerSerie(string $champ, ?int $niveau, ?int $serie): void
    {
        if ($serie !== null && ! DB::table('niveaux_series')->where(['niveau_id' => $niveau, 'serie_id' => $serie])->exists()) {
            $this->refuser($champ, 'Cette série n’existe pas à ce niveau.');
        }
    }
}

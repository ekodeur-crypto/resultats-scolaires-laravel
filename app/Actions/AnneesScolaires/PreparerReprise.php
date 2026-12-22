<?php

namespace App\Actions\AnneesScolaires;

use App\Actions\Concerns\ModifieAnnee;
use App\Enums\StatutAnnee;
use App\Enums\StatutReprise;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\MatiereEnseignee;
use App\Models\RepriseConfiguration;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Choisit ce qu'on reprend d'une année vers une année en préparation (F-ANN-002, RB-ANN-003). Rien n'est copié avant
 * ValiderReprise. Niveaux et séries sont permanents : ils n'ont pas à être repris. Les affectations viendront au
 * lot 3, les configurations d'examens au lot 4.
 */
final class PreparerReprise
{
    use ModifieAnnee;

    /** @param  array{classes?: list<int>, matieres?: list<int>, coefficients?: bool}  $elements  identifiants des classes et matières de l'année source */
    public function executer(User $auteur, AnneeScolaire $source, AnneeScolaire $cible, array $elements): RepriseConfiguration
    {
        Autorisation::exigerPartout($auteur, 'annees.reprendre');

        return $this->dansAnnee($cible->id, function (AnneeScolaire $cible) use ($auteur, $source, $elements): RepriseConfiguration {
            if ($cible->is($source)) {
                $this->refuser('source', 'Choisissez une autre année à reprendre.');
            }

            if ($cible->statut !== StatutAnnee::EnPreparation) {
                $this->refuser('cible', 'On ne reprend une configuration que dans une année en préparation.');
            }

            if (RepriseConfiguration::query()->where('cible_id', $cible->id)->where('statut', StatutReprise::Preparee)->exists()) {
                $this->refuser('cible', 'Une reprise attend déjà : validez-la ou annulez-la d’abord.');
            }

            $choix = Validator::make($elements + ['classes' => [], 'matieres' => [], 'coefficients' => false], [
                'classes' => ['array'],
                'classes.*' => ['integer', 'distinct', Rule::exists(ClasseAnnuelle::class, 'id')->where('annee_scolaire_id', $source->id)],
                'matieres' => ['array'],
                'matieres.*' => ['integer', 'distinct', Rule::exists(MatiereEnseignee::class, 'id')->where('annee_scolaire_id', $source->id)],
                'coefficients' => ['boolean'],
            ])->validate();

            if ($choix['classes'] === [] && $choix['matieres'] === []) {
                $this->refuser('classes', 'Choisissez au moins une classe ou une matière.');
            }

            if ($choix['coefficients'] && $choix['matieres'] === []) {
                $this->refuser('coefficients', 'Les coefficients se reprennent avec leurs matières.');
            }

            $reprise = RepriseConfiguration::query()->create([
                'source_id' => $source->id,
                'cible_id' => $cible->id,
                'elements' => [
                    'classes' => array_map(intval(...), array_values($choix['classes'])),
                    'matieres' => array_map(intval(...), array_values($choix['matieres'])),
                    'coefficients' => (bool) $choix['coefficients'],
                ],
                'statut' => StatutReprise::Preparee,
            ]);

            Journal::operation('annees.reprendre', "annee_scolaire:{$cible->id}", $auteur,
                nouvelle: ['source' => $source->intitule, ...$reprise->elements]);

            return $reprise;
        });
    }
}

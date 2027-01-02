<?php

namespace App\Livewire\Administration\Examens;

use App\Actions\Configuration\EnregistrerBareme;
use App\Actions\Configuration\ValiderParametres;
use App\Actions\Examens\CreerExamen as CreerExamenOperation;
use App\Enums\RegleRattrapage;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\Bareme;
use App\Models\ClasseAnnuelle;
use App\Models\ParametresCalcul;
use App\Models\ParametresNotation;
use App\Models\Periode;
use App\Models\TypeExamen;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Création d'un examen en brouillon (F-EXA-002, F-EXA-006). La page propose aussi ce qui doit exister avant :
 * périodes de l’année, barème et règles en vigueur.
 */
#[Title('Nouvel examen')]
class CreerExamen extends Component
{
    use AnneeDeTravail;

    public string $nom = '';

    public string $type = '';

    public string $periode = '';

    public string $debut = '';

    public string $fin = '';

    /** Note retenue après un rattrapage ; vide : la règle du type d'examen, sinon pas de rattrapage (F-EXA-005). */
    public string $rattrapage = '';

    /** @var list<string> */
    public array $classes = [];

    public function creerBareme(EnregistrerBareme $enregistrer): void
    {
        $this->authorize('configuration.configurer_baremes');

        $this->executerOperation(fn () => $enregistrer->executer(auth()->user(), [
            'libelle' => 'Sur 20', 'note_minimale' => '0', 'note_maximale' => '20',
        ]));
        session()->flash('statut', 'Barème sur 20 créé.');
    }

    public function validerRegles(ValiderParametres $valider): void
    {
        $this->authorize('configuration.configurer_calcul');

        $this->executerOperation(fn () => DB::transaction(function () use ($valider): void {
            foreach ([ParametresNotation::class, ParametresCalcul::class] as $modele) {
                if ($modele::query()->where('est_courante', true)->exists()) {
                    continue;
                }

                $version = $modele::query()->whereNull('validee_le')->orderByDesc('version')->first();

                if ($version !== null) {
                    $valider->executer(auth()->user(), $version);
                }
            }
        }));
        session()->flash('statut', 'Règles de l’établissement en vigueur.');
    }

    public function enregistrerBrouillon(CreerExamenOperation $creation): void
    {
        $this->authorize('examens.creer');

        $this->validate([
            'nom' => ['required', 'string', 'max:120'],
            'type' => ['required'],
            'periode' => ['required'],
            'debut' => ['required', 'date'],
            'fin' => ['required', 'date', 'after_or_equal:debut'],
            'classes' => ['required', 'array', 'min:1'],
            'rattrapage' => ['nullable', Rule::enum(RegleRattrapage::class)],
        ], [
            'nom.required' => 'Donnez un nom à l’examen.',
            'type.required' => 'Choisissez le type.',
            'periode.required' => 'Choisissez la période.',
            'debut.required' => 'Indiquez la date de début.',
            'fin.required' => 'Indiquez la date de fin.',
            'fin.after_or_equal' => 'La date de fin ne peut pas précéder la date de début.',
            'classes.required' => 'Choisissez au moins une classe.',
        ]);

        $examen = null;
        $this->executerOperation(function () use ($creation, &$examen): void {
            $examen = $creation->executer(
                auth()->user(),
                Periode::query()->findOrFail((int) $this->periode),
                TypeExamen::query()->findOrFail((int) $this->type),
                [
                    'intitule' => $this->nom,
                    'date_debut' => $this->debut,
                    'date_fin' => $this->fin,
                    'classes' => array_map(intval(...), array_values($this->classes)),
                    ...($this->rattrapage === '' ? [] : ['regle_rattrapage' => $this->rattrapage]),
                ],
            );
        });

        $this->redirectRoute('administration.examens.show', $examen->id);
    }

    public function render(): View
    {
        $annee = $this->anneeDeTravail();
        $periodes = $annee?->periodes()->orderBy('numero')->pluck('libelle', 'id')->all() ?? [];
        if (! $periodes) {
            return view('livewire.administration.examens.creer-examen', compact('annee', 'periodes'));
        }

        return view('livewire.administration.examens.creer-examen', [
            'annee' => $annee,
            'types' => TypeExamen::query()->where('actif', true)->orderBy('libelle')->pluck('libelle', 'id')->all(),
            'periodes' => $periodes,
            'reglesRattrapage' => ['' => 'Selon le type d’examen'] + collect(RegleRattrapage::cases())
                ->mapWithKeys(fn (RegleRattrapage $r): array => [$r->value => $r->libelle()])->all(),
            'classesDisponibles' => ClasseAnnuelle::query()->where('annee_scolaire_id', $annee?->id)
                ->orderBy('libelle')->pluck('libelle', 'id')->all(),
            'sansBareme' => ! Bareme::query()->where('actif', true)->exists(),
            'sansRegles' => ! ParametresNotation::query()->where('est_courante', true)->exists()
                || ! ParametresCalcul::query()->where('est_courante', true)->exists(),
        ]);
    }
}

<?php

namespace App\Livewire\Administration\Examens;

use App\Actions\AnneesScolaires\DefinirPeriodes;
use App\Actions\Configuration\EnregistrerBareme;
use App\Actions\Configuration\ValiderParametres;
use App\Actions\Examens\CreerExamen as CreerExamenOperation;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\Bareme;
use App\Models\ClasseAnnuelle;
use App\Models\ParametresCalcul;
use App\Models\ParametresNotation;
use App\Models\Periode;
use App\Models\TypeExamen;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Création d'un examen en brouillon (F-EXA-002, F-EXA-006). La page propose aussi ce qui doit exister avant :
 * dates des trimestres, barème et règles en vigueur.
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

    /** @var list<string> */
    public array $classes = [];

        /** @var list<array{date_debut: string, date_fin: string}> */
    public array $trimestres = [];

    public function mount(): void
    {
        $annee = $this->anneeDeTravail();

        if ($annee === null) {
            return;
        }

        $an = $annee->date_debut->year;
        $this->trimestres = [
            ['date_debut' => $annee->date_debut->toDateString(), 'date_fin' => "{$an}-12-18"],
            ['date_debut' => ($an + 1).'-01-04', 'date_fin' => ($an + 1).'-03-26'],
            ['date_debut' => ($an + 1).'-04-12', 'date_fin' => $annee->date_fin->toDateString()],
        ];
    }

    public function definirPeriodes(DefinirPeriodes $definir): void
    {
        $this->authorize('annees.preparer');
        $annee = $this->anneeDeTravail();
        abort_if($annee === null, 404);

        $this->executerOperation(fn () => $definir->executer(auth()->user(), $annee, $this->trimestres));
        session()->flash('statut', 'Trimestres enregistrés.');
    }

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
                ],
            );
        });

        $this->redirectRoute('administration.examens.show', $examen->id);
    }

    public function render(): View
    {
        $annee = $this->anneeDeTravail();
        $periodes = Periode::query()->where('annee_scolaire_id', $annee?->id)->orderBy('numero')->pluck('libelle', 'id')->all();
        return view('livewire.administration.examens.creer-examen', [
            'annee' => $annee,
            'types' => TypeExamen::query()->where('actif', true)->orderBy('libelle')->pluck('libelle', 'id')->all(),
            'periodes' => $periodes,
            'classesDisponibles' => ClasseAnnuelle::query()->where('annee_scolaire_id', $annee?->id)
                ->orderBy('libelle')->pluck('libelle', 'id')->all(),
            'sansBareme' => ! Bareme::query()->where('actif', true)->exists(),
            'sansRegles' => ! ParametresNotation::query()->where('est_courante', true)->exists()
                || ! ParametresCalcul::query()->where('est_courante', true)->exists(),
        ]);
    }
}

<?php

namespace App\Livewire\Administration\Annees;

use App\Actions\AnneesScolaires\CreerAnnee as CreerAnneeScolaire;
use App\Actions\AnneesScolaires\PreparerReprise;
use App\Actions\AnneesScolaires\ValiderReprise;
use App\Livewire\Concerns\AfficheMessages;
use App\Models\AnneeScolaire;
use App\Support\Interface\Messages;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Création d'une année scolaire et reprise de l'année courante (F-ANN-001, F-ANN-002).
 * Les élèves ne changent pas de classe automatiquement (RB-ANN-004).
 */
#[Title('Nouvelle année scolaire')]
class CreerAnnee extends Component
{
    use AfficheMessages;

    public string $nom = '';

    public string $debut = '';

    public string $fin = '';

    /** @var array<string, bool> */
    public array $reprise = ['structure' => true, 'matieres' => true];

    public function mount(): void
    {
        $courante = AnneeScolaire::courante();
        $annee = $courante
            ? $courante->date_debut->year + 1
            : now()->year - (now()->month < 8 ? 1 : 0);

        $this->nom = $annee.'-'.($annee + 1);
        $this->debut = $annee.'-09-01';
        $this->fin = ($annee + 1).'-07-15';
    }

    public function creer(CreerAnneeScolaire $creation, PreparerReprise $preparation, ValiderReprise $validation): void
    {
        $this->authorize('annees.creer');

        $this->validate([
            'nom' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'debut' => ['required', 'date'],
            'fin' => ['required', 'date', 'after:debut'],
            'reprise.*' => ['boolean'],
        ], [
            'nom.required' => 'Indiquez le nom de l’année.',
            'nom.regex' => 'Le nom s’écrit comme 2027-2028.',
            'debut.required' => 'Indiquez la date de début.',
            'fin.required' => 'Indiquez la date de fin.',
            'fin.after' => 'La fin doit être après le début.',
        ]);

        $source = AnneeScolaire::courante();

        try {
            // Tout ou rien : si la reprise est refusée, l'année n'est pas créée.
            DB::transaction(function () use ($creation, $preparation, $validation, $source): void {
                $annee = $creation->executer(auth()->user(), [
                    'intitule' => $this->nom,
                    'date_debut' => $this->debut,
                    'date_fin' => $this->fin,
                ]);

                $elements = $source ? $this->elementsAReprendre($source) : null;

                if ($elements !== null) {
                    $validation->executer(auth()->user(), $preparation->executer(auth()->user(), $source, $annee, $elements));
                }
            });
        } catch (ValidationException $e) {
            // Les noms des champs de l'opération ne sont pas ceux de l'écran.
            $champs = ['intitule' => 'nom', 'date_debut' => 'debut', 'date_fin' => 'fin'];
            $erreurs = [];

            foreach ($e->errors() as $cle => $messages) {
                $erreurs[$champs[$cle] ?? 'general'] = $messages;
            }

            if (isset($erreurs['general'])) {
                $action = null;

                foreach (array_keys($e->errors()) as $cle) {
                    $action ??= Messages::actionPour((string) $cle);
                }

                $this->annoncerErreur(implode(' ', $erreurs['general']), $action);
            }

            throw ValidationException::withMessages($erreurs);
        }

        session()->flash('statut', 'Année créée. Indiquez ensuite les dates des trimestres ou des semestres.');
        $this->redirectRoute('administration.annees.index');
    }

    public function render(): View
    {
        return view('livewire.administration.annees.creer-annee', [
            'precedente' => AnneeScolaire::courante()?->intitule,
            'choix' => [
                'structure' => 'Reprendre la structure des classes',
                'matieres' => 'Reprendre les matières et coefficients',
            ],
        ]);
    }

    /** @return ?array{classes: list<int>, matieres: list<int>, coefficients: bool} */
    private function elementsAReprendre(AnneeScolaire $source): ?array
    {
        $classes = $this->reprise['structure']
            ? $source->classesAnnuelles()->pluck('id')->all()
            : [];

        // Sans les classes, on ne reprend que les matières qui ne dépendent d'aucune classe.
        $matieres = $this->reprise['matieres']
            ? $source->matieresEnseignees()
                ->when(! $this->reprise['structure'], fn ($q) => $q->whereNull('classe_annuelle_id'))
                ->pluck('id')->all()
            : [];

        if ($classes === [] && $matieres === []) {
            return null;
        }

        return ['classes' => $classes, 'matieres' => $matieres, 'coefficients' => $matieres !== []];
    }
}

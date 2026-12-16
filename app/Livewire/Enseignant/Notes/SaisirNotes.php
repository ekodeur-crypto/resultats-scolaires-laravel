<?php

namespace App\Livewire\Enseignant\Notes;

use App\Enums\StatutNote;
use App\Support\DonneesDemoEnseignant;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Saisie des notes d'une classe pour une matière (F-NOT-001 à F-NOT-005, RB-NOT-004, RB-NOT-005).
 * Une grille sur grand écran ; un élève à la fois sur téléphone. MAQUETTE : rien n'est enregistré.
 *
 * À faire au lot 6 : $this->authorize() dans chaque action (SEC-002), classe et élèves lus dans le
 * périmètre de l'enseignant (SEC-003), Action SoumettreSaisie, brouillon enregistré en base.
 */
#[Layout('layouts::enseignant')]
#[Title('Saisie des notes')]
class SaisirNotes extends Component
{
    #[Locked]
    public string $classe = '';

    /** @var array<string, array{note: string, statut: string, appreciation: string}> */
    public array $saisies = [];

    /** Élève affiché en mode téléphone (0 = premier). */
    public int $indexEleve = 4;

    public ?string $enregistreA = '14:32';

    public bool $confirmationOuverte = false;

    #[Locked]
    public bool $soumise = false;

    public function mount(string $classe): void
    {
        abort_if(DonneesDemoEnseignant::classe($classe) === null, 404);

        $this->classe = $classe;
        $this->saisies = DonneesDemoEnseignant::saisiesInitiales();
    }

    /** Appelé après chaque champ modifié : on vérifie la note puis on « enregistre » (blur, ADR Livewire). */
    public function updated(string $nom): void
    {
        if ($this->soumise) {
            return;
        }

        if (preg_match('/^saisies\.(e\d+)\.statut$/', $nom, $m) === 1) {
            $statut = StatutNote::tryFrom($this->saisies[$m[1]]['statut']);

            if ($statut === null) {
                $this->saisies[$m[1]]['statut'] = StatutNote::Present->value;
            } elseif (! $statut->accepteUneNote()) {
                $this->saisies[$m[1]]['note'] = '';
            }
        }

        if (preg_match('/^saisies\.e\d+\.note$/', $nom) === 1) {
            $this->validateOnly($nom, [
                // 0 à 20, virgule ou point, deux décimales au plus — sans passer par un float.
                $nom => ['nullable', 'regex:/^(20([.,]0{1,2})?|(1\d|\d)([.,]\d{1,2})?)$/'],
            ], [
                'regex' => 'Note entre 0 et '.DonneesDemoEnseignant::bareme().'.',
            ]);
        }

        $this->enregistreA = now()->format('H:i');
    }

    public function precedent(): void
    {
        $this->indexEleve = max(0, $this->indexEleve - 1);
    }

    public function suivant(): void
    {
        $this->indexEleve = min(count(DonneesDemoEnseignant::eleves()) - 1, $this->indexEleve + 1);
    }

    public function ouvrirConfirmation(): void
    {
        if (! $this->soumise) {
            $this->confirmationOuverte = true;
        }
    }

    public function annuler(): void
    {
        $this->confirmationOuverte = false;
    }

    public function soumettre(): void
    {
        // TODO lot 6 : Action SoumettreSaisie (transaction, verrouillage de la saisie, audit F-AUD-005).
        $this->soumise = true;
        $this->confirmationOuverte = false;
        session()->flash('statut', 'Saisie soumise au contrôle (maquette : rien n’est enregistré).');
    }

    public function render(): View
    {
        $classe = DonneesDemoEnseignant::classe($this->classe);
        $eleves = DonneesDemoEnseignant::eleves();
        $horsVue = DonneesDemoEnseignant::horsVue();

        $manquantes = $horsVue['manquantes'];
        $saisies = $horsVue['saisies'];

        foreach ($eleves as $e) {
            $s = $this->saisies[$e['id']] ?? ['note' => '', 'statut' => StatutNote::Present->value];
            if ($s['statut'] === StatutNote::Present->value) {
                $s['note'] === '' ? $manquantes++ : $saisies++;
            }
        }

        $total = $classe['eleves'];

        return view('livewire.enseignant.notes.saisir-notes', [
            'examen' => DonneesDemoEnseignant::contexte()['examen'],
            'classeNom' => $classe['nom'],
            'matiere' => $classe['matiere'],
            'bareme' => DonneesDemoEnseignant::bareme(),
            'eleves' => $eleves,
            'optionsStatut' => collect(StatutNote::cases())->mapWithKeys(fn (StatutNote $s) => [$s->value => $s->libelle()])->all(),
            'total' => $total,
            'notesSaisies' => $saisies,
            'manquantes' => $manquantes,
            'courant' => $eleves[$this->indexEleve] ?? $eleves[0],
        ]);
    }
}

<?php

namespace App\Livewire\Administration\Examens;

use App\Actions\Examens\ChangerStatutExamen;
use App\Actions\Examens\EnregistrerEpreuve;
use App\Actions\Examens\ValiderConfiguration;
use App\Actions\Notes\ChangerEtatFeuille;
use App\Enums\EtatSaisie;
use App\Enums\StatutExamen;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\Bareme;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Support\Autorisation\Autorisation;
use App\Support\Notes\ControleNotes;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Un examen : épreuves, ouverture, contrôle des feuilles de notes et clôture (F-EXA-003, F-NOT-007). */
#[Title('Examen')]
class DetailExamen extends Component
{
    use AnneeDeTravail;

    #[Locked]
    public int $examenId;

    public string $date = '';

    public string $bareme = '';

    public string $motif = '';

    public function mount(string $examen): void
    {
        $this->examenId = (int) $examen;
        $this->date = $this->examen()->date_debut->toDateString();
        $this->bareme = (string) Bareme::query()->where('actif', true)->value('id');
    }

    /** Crée une épreuve pour chaque matière qui n'en a pas encore. */
    public function creerEpreuves(EnregistrerEpreuve $enregistrer): void
    {
        $this->authorize('examens.configurer_sessions');
        $this->validate(['date' => ['required', 'date'], 'bareme' => ['required']], [
            'date.required' => 'Indiquez la date des épreuves.',
            'bareme.required' => 'Choisissez un barème.',
        ]);
        $examen = $this->examen();

        $this->executerOperation(fn () => DB::transaction(function () use ($enregistrer, $examen): void {
            $deja = $examen->epreuves()->where('active', true)->pluck('matiere_id');

            foreach ($examen->matieres()->where('active', true)->whereNotIn('matiere_id', $deja)->pluck('matiere_id')->unique() as $matiere) {
                $enregistrer->executer(auth()->user(), $examen, [
                    'matiere_id' => (int) $matiere,
                    'date' => $this->date,
                    'bareme_id' => (int) $this->bareme,
                ], motif: $this->motif ?: null);
            }
        }));
        session()->flash('statut', 'Épreuves créées.');
    }

    public function validerConfiguration(ValiderConfiguration $valider): void
    {
        $this->authorize('examens.modifier');
        $this->executerOperation(fn () => $valider->executer(auth()->user(), $this->examen()));
        session()->flash('statut', 'Configuration validée.');
    }

    public function changerStatut(string $statut, ChangerStatutExamen $changement): void
    {
        $cible = StatutExamen::from($statut);
        $this->authorize($cible === StatutExamen::Clos ? 'examens.cloturer' : 'examens.modifier');
        $this->executerOperation(fn () => $changement->executer(auth()->user(), $this->examen(), $cible, $this->motif ?: null));
        session()->flash('statut', 'Examen : '.$cible->libelle().'.');
    }

    public function changerFeuille(int $id, string $etat, ChangerEtatFeuille $changement): void
    {
        $feuille = EpreuveClasse::query()->where('examen_id', $this->examen()->id)->findOrFail($id);
        $cible = EtatSaisie::from($etat);
        $this->authorize(match ($cible) {
            EtatSaisie::Verrouillee => 'notes.verrouiller',
            EtatSaisie::Validee => 'notes.valider',
            default => 'notes.controler',
        });

        $this->executerOperation(fn () => $changement->executer(auth()->user(), $feuille, $cible, $this->motif ?: null));
        $this->motif = '';
        session()->flash('statut', 'Feuille : '.$cible->libelle().'.');
    }

    public function render(): View
    {
        $examen = $this->examen();

        return view('livewire.administration.examens.detail-examen', [
            'examen' => $examen,
            'epreuves' => $examen->epreuves()->where('active', true)->with(['classes' => fn ($q) => $q->where('active', true)->with('classeAnnuelle')])->orderBy('date')->get(),
            'baremes' => Bareme::query()->where('actif', true)->pluck('libelle', 'id')->all(),
            'participants' => $examen->participations()->count(),
            'feuilles' => auth()->user()->can('notes.consulter') ? ControleNotes::suivi(auth()->user(), $examen)->get() : collect(),
        ]);
    }

    private function examen(): Examen
    {
        return Autorisation::limiter(Examen::query(), auth()->user(), 'examens.consulter')->findOrFail($this->examenId);
    }
}

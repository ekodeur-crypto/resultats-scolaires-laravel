<?php

namespace App\Livewire\Administration\Notes;

use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\Examen;
use App\Support\Autorisation\Autorisation;
use App\Support\Notes\ControleNotes;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Suivi des feuilles de notes d'un examen, limité au périmètre (F-NOT-006, SEC-003). */
#[Title('Notes')]
class ListeNotes extends Component
{
    use AnneeDeTravail;

    #[Url(as: 'examen')]
    public string $examen = '';

    public function render(): View
    {
        $annee = $this->anneeDeTravail();
        $examens = $annee === null ? [] : Autorisation::limiter(Examen::query(), auth()->user(), 'examens.consulter')
            ->where('annee_scolaire_id', $annee->id)->orderByDesc('date_debut')->pluck('intitule', 'id')->all();

        if ($this->examen === '' || ! isset($examens[(int) $this->examen])) {
            $this->examen = $examens === [] ? '' : (string) array_key_first($examens);
        }

        $feuilles = [];

        if ($this->examen !== '') {
            $feuilles = ControleNotes::suivi(auth()->user(), Examen::query()->findOrFail((int) $this->examen))
                ->orderBy('id')->get()
                ->map(fn ($feuille): array => [
                    'id' => $feuille->id,
                    'classe' => $feuille->classeAnnuelle->libelle,
                    'matiere' => $feuille->matiere->libelle,
                    'epreuve' => $feuille->epreuve->libelle,
                    'eleves' => $feuille->attendues,
                    'saisie' => $feuille->attendues === 0 ? 0 : intdiv($feuille->renseignees * 100, $feuille->attendues),
                    'manquantes' => max(0, $feuille->attendues - $feuille->renseignees),
                    'etat' => $feuille->statut_saisie,
                ])->all();
        }

        return view('livewire.administration.notes.liste-notes', [
            'annee' => $annee?->intitule,
            'examens' => $examens,
            'feuilles' => $feuilles,
        ]);
    }
}

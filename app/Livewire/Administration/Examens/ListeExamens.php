<?php

namespace App\Livewire\Administration\Examens;

use App\Enums\StatutExamen;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\Examen;
use App\Models\Periode;
use App\Support\Autorisation\Autorisation;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Liste des examens de l'année, limitée au périmètre du compte (SEC-003). */
#[Title('Examens')]
class ListeExamens extends Component
{
    use AnneeDeTravail;

    public string $recherche = '';

    public string $periode = 'toutes';

    public string $etat = 'tous';

    public function render(): View
    {
        $annee = $this->anneeDeTravail();
        $periodes = Periode::query()->where('annee_scolaire_id', $annee?->id)->orderBy('numero')->pluck('libelle', 'id')->all();

        $examens = Autorisation::limiter(Examen::query(), auth()->user(), 'examens.consulter')
            ->where('annee_scolaire_id', $annee?->id)
            ->when($this->recherche !== '', fn ($q) => $q->where('intitule', 'like', "%{$this->recherche}%"))
            ->when($this->periode !== 'toutes', fn ($q) => $q->where('periode_id', (int) $this->periode))
            ->when($this->etat !== 'tous', fn ($q) => $q->where('statut', $this->etat))
            ->with(['classes' => fn ($q) => $q->where('active', true)->with('classeAnnuelle')])
            ->orderByDesc('date_debut')->get()
            ->map(fn (Examen $e): array => [
                'slug' => $e->id,
                'nom' => $e->intitule,
                'periode' => $e->periode_id,
                'classes' => $e->classes->pluck('classeAnnuelle.libelle')->implode(', '),
                'dates' => $e->date_debut->format('d/m').' – '.$e->date_fin->format('d/m/Y'),
                'etat' => $e->statut,
            ])->all();

        return view('livewire.administration.examens.liste-examens', [
            'examens' => $examens,
            'periodes' => $periodes,
            'optionsPeriodes' => ['toutes' => 'Toutes les périodes'] + $periodes,
            'optionsEtats' => ['tous' => 'Tous les états'] + array_column(
                array_map(fn (StatutExamen $e): array => [$e->value, $e->libelle()], StatutExamen::cases()), 1, 0,
            ),
            'annee' => $annee?->intitule ?? '—',
        ]);
    }
}

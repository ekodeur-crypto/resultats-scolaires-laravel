<?php

namespace App\Livewire\Administration\Statistiques;

use App\Actions\Configuration\ValiderParametres;
use App\Actions\Statistiques\PreparerReglageStatistiques;
use App\Livewire\Concerns\SourceDeResultats;
use App\Models\ReglageStatistiques;
use App\Support\Statistiques\StatistiquesResultats;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Statistiques des résultats validés (F-STA-002, RB-STA-001 à 005). */
#[Title('Statistiques')]
class ConsultationStatistiques extends Component
{
    use SourceDeResultats;

    public string $classe = 'toutes';

    public string $base = '20';

    public string $seuil = '';

    public string $tranches = '0, 5, 10, 15, 20';

    public function mount(): void
    {
        $reglage = ReglageStatistiques::query()->where('est_courante', true)->first();

        if ($reglage !== null) {
            $this->base = (string) $reglage->base;
            $this->seuil = (string) ($reglage->seuil_reussite ?? '');
            $this->tranches = implode(', ', $reglage->tranches);
        }
    }

    public function enregistrerReglage(PreparerReglageStatistiques $preparer, ValiderParametres $valider): void
    {
        $this->authorize('configuration.modifier_parametres');
        $bornes = preg_split('/[\s;]+|,\s+/', trim($this->tranches), flags: PREG_SPLIT_NO_EMPTY);
        $this->executerOperation(fn () => DB::transaction(fn () => $valider->executer(auth()->user(), $preparer->executer(auth()->user(), [
            'base' => $this->base, 'seuil_reussite' => $this->seuil, 'tranches' => $bornes,
        ]))));
        session()->flash('statut', 'Réglage des statistiques enregistré.');
    }

    public function render(): View
    {
        $source = $this->sourceChoisie();
        $classes = $this->classesPermises('statistiques.consulter_classe');
        $classe = $classes->firstWhere('id', (int) $this->classe);

        return view('livewire.administration.statistiques.consultation-statistiques', [
            'optionsSources' => $this->sources(),
            'optionsClasses' => ['toutes' => 'Tout l’établissement'] + $classes->pluck('libelle', 'id')->all(),
            'statistiques' => $source === null ? null : StatistiquesResultats::lire(auth()->user(), $source, $classe),
        ]);
    }
}

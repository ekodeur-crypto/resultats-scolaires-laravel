<?php

namespace App\Livewire\Administration\Annees;

use App\Actions\AnneesScolaires\ActiverAnnee;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\AnneeScolaire;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Années scolaires : liste et activation (F-ANN-001, F-ANN-003). */
#[Title('Années scolaires')]
class ListeAnnees extends Component
{
    use AnneeDeTravail;

    #[Locked]
    public ?int $aActiver = null;

    public function ouvrirActivation(int $id): void
    {
        $this->authorize('annees.activer');
        $this->aActiver = $id;
        $this->resetValidation();
    }

    public function annuler(): void
    {
        $this->aActiver = null;
    }

    public function activer(ActiverAnnee $activation): void
    {
        $this->authorize('annees.activer');
        $annee = AnneeScolaire::query()->findOrFail($this->aActiver);
        $this->aActiver = null;
        $this->executerOperation(fn () => $activation->executer(auth()->user(), $annee));
        session()->flash('statut', "L’année {$annee->intitule} est l’année courante.");
    }

    public function render(): View
    {
        return view('livewire.administration.annees.liste-annees', [
            'annees' => AnneeScolaire::query()->orderByDesc('date_debut')->get(),
        ]);
    }
}

<?php

namespace App\Livewire\Administration\Annees;

use App\Actions\AnneesScolaires\CloturerAnnee;
use App\Actions\AnneesScolaires\ControlerCloture;
use App\Enums\StatutAnnee;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\AnneeScolaire;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Contrôles puis clôture d'une année (F-ANN-005, RB-ANN-005). La clôture ne se défait pas. */
#[Title('Clôture de l’année')]
class ClotureAnnee extends Component
{
    use AnneeDeTravail;

    #[Locked]
    public int $anneeId;

    public bool $malgreBlocages = false;

    public string $motif = '';

    public bool $confirmation = false;

    public function mount(string $annee): void
    {
        $this->anneeId = AnneeScolaire::query()->findOrFail((int) $annee)->id;
    }

    public function ouvrirConfirmation(): void
    {
        $this->authorize('annees.cloturer');
        $this->confirmation = true;
        $this->resetValidation();
    }

    public function annuler(): void
    {
        $this->confirmation = false;
    }

    public function cloturer(CloturerAnnee $cloture): void
    {
        $this->authorize('annees.cloturer');
        $this->confirmation = false;
        $annee = AnneeScolaire::query()->findOrFail($this->anneeId);
        $this->executerOperation(fn () => $cloture->executer(auth()->user(), $annee, $this->motif, $this->malgreBlocages));
        session()->flash('statut', "L’année {$annee->intitule} est clôturée.");
    }

    public function render(ControlerCloture $controle): View
    {
        $annee = AnneeScolaire::query()->findOrFail($this->anneeId);

        return view('livewire.administration.annees.cloture-annee', [
            'annee' => $annee,
            'controle' => $annee->statut === StatutAnnee::Active ? $controle->executer(auth()->user(), $annee) : null,
        ]);
    }
}

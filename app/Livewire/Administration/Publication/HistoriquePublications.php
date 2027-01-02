<?php

namespace App\Livewire\Administration\Publication;

use App\Actions\Publication\ChangerEtatPublication;
use App\Enums\EtatPublication;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\PublicationClasse;
use App\Support\Publication\ResultatsPublies;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Historique des publications : suspension, retrait et reprise, avec motif (F-PUB-006, RB-PUB-005, RB-PUB-006). */
#[Title('Publications')]
class HistoriquePublications extends Component
{
    use AnneeDeTravail;

    #[Locked]
    public ?int $choisie = null;

    #[Locked]
    public string $operation = 'suspendue';

    public string $motif = '';

    public function ouvrirSuspension(string $id): void
    {
        $this->authorize('publications.suspendre');
        $this->ouvrir($id, EtatPublication::Suspendue);
    }

    public function ouvrirRetrait(string $id): void
    {
        $this->authorize('publications.retirer');
        $this->ouvrir($id, EtatPublication::Retiree);
    }

    public function annuler(): void
    {
        $this->choisie = null;
        $this->motif = '';
        $this->resetValidation();
    }

    public function suspendre(ChangerEtatPublication $changement): void
    {
        $this->authorize($this->operation === 'retiree' ? 'publications.retirer' : 'publications.suspendre');
        $this->validate(
            ['motif' => ['required', 'string', 'min:3']],
            ['motif.required' => 'Le motif est obligatoire.', 'motif.min' => 'Expliquez la raison.'],
        );

        if ($this->choisie !== null) {
            $publication = $this->publication($this->choisie);
            $this->executerOperation(fn () => $changement->executer(auth()->user(), $publication, EtatPublication::from($this->operation), $this->motif));
            session()->flash('statut', 'Publication '.($this->operation === 'retiree' ? 'retirée.' : 'suspendue.'));
        }

        $this->annuler();
    }

    public function reprendre(string $id, ChangerEtatPublication $changement): void
    {
        $this->authorize('publications.publier');
        $publication = $this->publication((int) $id);
        $this->executerOperation(fn () => $changement->executer(auth()->user(), $publication, EtatPublication::Publiee));
        session()->flash('statut', 'Publication reprise.');
    }

    public function render(): View
    {
        return view('livewire.administration.publication.historique-publications', [
            'annee' => $this->anneeDeTravail(),
            'publications' => ResultatsPublies::historique(auth()->user())->get(),
        ]);
    }

    private function ouvrir(string $id, EtatPublication $vers): void
    {
        $this->choisie = $this->publication((int) $id)->id;
        $this->operation = $vers->value;
        $this->motif = '';
        $this->resetValidation();
    }

    private function publication(int $id): PublicationClasse
    {
        return ResultatsPublies::historique(auth()->user())->findOrFail($id);
    }
}

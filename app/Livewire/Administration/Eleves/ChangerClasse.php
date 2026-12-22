<?php

namespace App\Livewire\Administration\Eleves;

use App\Support\DonneesDemoEtablissement;
use App\Support\DonneesDemoExamens;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Changement de classe d'un élève (maquette « Changement de classe »). MAQUETTE : rien n'est enregistré.
 *
 * L'historique des notes de la classe d'origine est conservé ; les notes futures sont rattachées à la nouvelle
 * classe ; un motif est obligatoire (règles § 3). À faire au lot 3 : $this->authorize() (SEC-002), Action
 * ChangerClasse en transaction avec date de fin de l'ancienne inscription (jamais de suppression), audit.
 */
#[Title('Changer de classe')]
class ChangerClasse extends Component
{
    #[Locked]
    public string $eleve = '';

    public string $classe = '6e-b';

    public string $dateEffet = '2026-12-15';

    public string $motif = '';

    public function mount(string $eleve): void
    {
        abort_if(DonneesDemoEtablissement::eleve($eleve) === null, 404);

        $this->eleve = $eleve;
    }

    public function confirmer(): void
    {
        $this->authorize('eleves.changer_classe');

        $this->validate([
            'classe' => ['required', 'in:'.implode(',', array_keys($this->classesPossibles()))],
            'dateEffet' => ['required', 'date'],
            'motif' => ['required', 'string', 'min:3'],
        ], [
            'classe.in' => 'Choisissez une autre classe que la classe actuelle.',
            'dateEffet.required' => 'Indiquez la date d’effet.',
            'motif.required' => 'Le motif est obligatoire pour changer un élève de classe.',
            'motif.min' => 'Expliquez la raison du changement.',
        ]);

        // TODO lot 3 : Action ChangerClasse (transaction, historique conservé, audit RB-AUD-002).
        session()->flash('statut', 'Changement de classe confirmé (maquette : rien n’est enregistré).');
        $this->reset('motif');
    }

    /** @return array<string, string> les classes sauf la classe actuelle de l'élève */
    private function classesPossibles(): array
    {
        $actuelle = DonneesDemoEtablissement::eleve($this->eleve)['classe'] ?? '';

        return array_filter(DonneesDemoExamens::classes(), fn (string $nom): bool => $nom !== $actuelle);
    }

    public function render(): View
    {
        return view('livewire.administration.eleves.changer-classe', [
            'fiche' => DonneesDemoEtablissement::eleve($this->eleve),
            'classes' => $this->classesPossibles(),
        ]);
    }
}

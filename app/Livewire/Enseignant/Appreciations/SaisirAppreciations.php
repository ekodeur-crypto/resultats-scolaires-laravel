<?php

namespace App\Livewire\Enseignant\Appreciations;

use App\Support\DonneesDemoAppreciations;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Appréciations de l'enseignant sur les élèves d'une classe et d'une matière (maquette « Appréciations »).
 * MAQUETTE : rien n'est enregistré.
 *
 * À faire au lot 5 : $this->authorize() (SEC-002), classe et matière limitées aux affectations de l'enseignant
 * (SEC-003), Action EnregistrerAppreciations en transaction, audit. La longueur maximale (255 caractères
 * ci-dessous) est un choix de maquette à confirmer.
 */
#[Layout('layouts::enseignant')]
#[Title('Appréciations')]
class SaisirAppreciations extends Component
{
    /** @var array<string, string> identifiant d'élève => appréciation */
    public array $appreciations = [];

    public function mount(): void
    {
        foreach (DonneesDemoAppreciations::eleves() as $id => $eleve) {
            $this->appreciations[$id] = $eleve['appreciation'];
        }
    }

    public function enregistrer(): void
    {
        $this->authorize('notes.saisir');

        $this->validate([
            'appreciations.*' => ['nullable', 'string', 'max:255'],
        ], [
            'appreciations.*.max' => 'Une appréciation ne dépasse pas 255 caractères.',
        ]);

        // Une propriété publique vient du navigateur : on ne garde que les élèves de la classe (SEC-003).
        $this->appreciations = array_intersect_key($this->appreciations, DonneesDemoAppreciations::eleves());

        // TODO lot 5 : Action EnregistrerAppreciations (transaction, audit).
        session()->flash('statut', 'Appréciations enregistrées (maquette : rien n’est enregistré).');
    }

    public function render(): View
    {
        return view('livewire.enseignant.appreciations.saisir-appreciations', [
            'entete' => DonneesDemoAppreciations::entete(),
            'eleves' => DonneesDemoAppreciations::eleves(),
        ]);
    }
}

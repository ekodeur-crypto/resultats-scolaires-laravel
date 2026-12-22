<?php

namespace App\Livewire\Administration\Publication;

use App\Enums\EtatPublication;
use App\Support\DonneesDemoResultats;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Historique des publications, suspension et reprise (maquettes 33 et 34). MAQUETTE : l'état ne vit
 * que le temps de la page, rien n'est enregistré.
 *
 * Chaque publication conserve sa date, son auteur, son périmètre et la version des résultats ; un retrait
 * ne supprime pas les résultats. Un motif est obligatoire pour retirer une publication (règles § 3).
 * À faire au lot 9 : $this->authorize() dans chaque action (SEC-002), Action SuspendrePublication en
 * transaction, notification, journal d'audit (RB-AUD-002).
 */
#[Title('Publications')]
class HistoriquePublications extends Component
{
    /** @var array<string, string> identifiant de publication => état (valeur de EtatPublication) */
    #[Locked]
    public array $etats = [];

    #[Locked]
    public ?string $suspensionId = null;

    public string $motif = '';

    public function mount(): void
    {
        foreach (DonneesDemoResultats::publications() as $id => $publication) {
            $this->etats[$id] = $publication['etat']->value;
        }
    }

    public function ouvrirSuspension(string $id): void
    {
        $this->authorize('publications.suspendre');

        if (($this->etats[$id] ?? null) === EtatPublication::Publiee->value) {
            $this->suspensionId = $id;
            $this->motif = '';
            $this->resetValidation();
        }
    }

    public function annuler(): void
    {
        $this->suspensionId = null;
        $this->motif = '';
        $this->resetValidation();
    }

    public function suspendre(): void
    {
        $this->authorize('publications.suspendre');

        $this->validate(
            ['motif' => ['required', 'string', 'min:3']],
            ['motif.required' => 'Le motif est obligatoire pour suspendre une publication.', 'motif.min' => 'Expliquez la raison de la suspension.'],
        );

        if ($this->suspensionId !== null && isset($this->etats[$this->suspensionId])) {
            $this->etats[$this->suspensionId] = EtatPublication::Suspendue->value;
            session()->flash('statut', 'Publication suspendue (maquette : rien n’est enregistré).');
        }

        $this->annuler();
    }

    public function reprendre(string $id): void
    {
        $this->authorize('publications.publier');

        if (($this->etats[$id] ?? null) === EtatPublication::Suspendue->value) {
            $this->etats[$id] = EtatPublication::Publiee->value;
            session()->flash('statut', 'Publication reprise (maquette : rien n’est enregistré).');
        }
    }

    public function render(): View
    {
        $publications = DonneesDemoResultats::publications();

        return view('livewire.administration.publication.historique-publications', [
            'publications' => $publications,
            'perimetreSuspension' => $this->suspensionId !== null ? ($publications[$this->suspensionId]['perimetre'] ?? '') : '',
        ]);
    }
}

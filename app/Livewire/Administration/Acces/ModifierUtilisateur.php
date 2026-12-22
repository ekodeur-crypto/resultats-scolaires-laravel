<?php

namespace App\Livewire\Administration\Acces;

use App\Actions\Administration\Comptes\ModifierCompte;
use App\Livewire\Concerns\SaisieCompte;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Modification des informations d'un compte (F-ADM-002). Le profil se change avec les permissions, pas ici. */
class ModifierUtilisateur extends Component
{
    use SaisieCompte;

    #[Locked]
    public int $compteId;

    public function mount(int $utilisateur): void
    {
        $compte = User::query()->findOrFail($utilisateur);
        $this->authorize('modifier', $compte);

        $this->compteId = $compte->id;
        $this->nom = $compte->name;
        $this->identifiant = $compte->identifiant;
        $this->courriel = $compte->email ?? '';
        $this->telephone = $compte->telephone ?? '';
    }

    public function enregistrer(ModifierCompte $modifierCompte): void
    {
        $compte = User::query()->findOrFail($this->compteId);
        $this->authorize('modifier', $compte);

        $modifierCompte->executer(auth()->user(), $compte, $this->validerCompte($compte));

        session()->flash('statut', 'Compte modifié.');
        $this->redirectRoute('administration.acces.utilisateurs.show', $compte);
    }

    public function render(): View
    {
        return view('livewire.administration.acces.modifier-utilisateur')->title('Modifier un compte');
    }
}

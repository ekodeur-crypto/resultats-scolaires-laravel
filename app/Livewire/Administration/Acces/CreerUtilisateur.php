<?php

namespace App\Livewire\Administration\Acces;

use App\Support\DonneesDemoAcces;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Création d'un compte utilisateur et envoi d'une invitation (maquette « Nouvel utilisateur »).
 * MAQUETTE : rien n'est enregistré, aucune invitation n'est envoyée.
 *
 * Le compte est créé sans mot de passe : l'utilisateur reçoit une invitation pour définir le sien.
 * À faire au lot 1 : $this->authorize() (SEC-002) avec une permission propre (SEC-004), courriel unique en
 * base (contrainte d'unicité, règles § 5), Action CreerUtilisateur en transaction, lien d'invitation signé et
 * à durée limitée, journal d'audit (RB-AUD-002).
 */
#[Title('Nouvel utilisateur')]
class CreerUtilisateur extends Component
{
    public string $nom = 'Esso Tchalla';

    public string $courriel = 'esso@cs2a.tg';

    public string $profil = 'delegue';

    public string $telephone = '';

    public function creer(): void
    {
        $this->validate([
            'nom' => ['required', 'string', 'max:120'],
            'courriel' => ['required', 'email:rfc', 'max:190'],
            'profil' => ['required', 'in:'.implode(',', array_keys(DonneesDemoAcces::profilsAttribuables()))],
            'telephone' => ['nullable', 'regex:/^\+?[0-9 ]{8,16}$/'],
        ], [
            'nom.required' => 'Indiquez le nom complet.',
            'courriel.required' => 'Indiquez le courriel : l’invitation y sera envoyée.',
            'courriel.email' => 'Ce courriel n’est pas valide.',
            'telephone.regex' => 'Le téléphone s’écrit comme +228 90 00 00 00.',
        ]);

        // TODO lot 1 : Action CreerUtilisateur (courriel unique, invitation signée, transaction, audit).
        session()->flash('statut', 'Compte créé et invitation envoyée (maquette : rien n’est enregistré).');
    }

    public function render(): View
    {
        return view('livewire.administration.acces.creer-utilisateur', [
            'profils' => DonneesDemoAcces::profilsAttribuables(),
        ]);
    }
}

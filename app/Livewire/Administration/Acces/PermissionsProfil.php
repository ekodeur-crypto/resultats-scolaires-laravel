<?php

namespace App\Livewire\Administration\Acces;

use App\Support\DonneesDemoAcces;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Permissions d'un profil, par action : voir / agir / déléguer (maquette « Permissions du profil »).
 * MAQUETTE : rien n'est enregistré ; seul le profil « Administrateur délégué » est maquetté.
 *
 * Tout ce qui n'est pas autorisé explicitement est refusé (SEC-001). Saisir, contrôler, valider et publier
 * sont des permissions distinctes (SEC-004). Un changement de profil ne modifie jamais silencieusement les
 * droits des utilisateurs actuels : l'application aux comptes existants est un choix explicite et audité.
 *
 * À faire au lot 1 : $this->authorize() avec une permission propre (SEC-002), Action
 * EnregistrerPermissionsProfil en transaction, journal d'audit (ancienne et nouvelle valeur, RB-AUD-002).
 */
#[Title('Permissions du profil')]
class PermissionsProfil extends Component
{
    #[Locked]
    public string $profil = '';

    /** @var array<string, array{voir: bool, agir: bool, deleguer: bool}> */
    public array $permissions = [];

    public string $portee = 'futurs';

    public function mount(string $profil): void
    {
        abort_if(DonneesDemoAcces::profil($profil) === null, 404);

        $this->profil = $profil;
        $this->permissions = DonneesDemoAcces::permissions($profil) ?? [];
    }

    public function enregistrer(): void
    {
        $this->authorize('profils.modifier');

        $this->validate([
            'portee' => ['required', 'in:existants,futurs'],
        ], [
            'portee.in' => 'Choisissez si le changement s’applique aux utilisateurs existants.',
        ]);

        // Une propriété publique vient du navigateur : on ne garde que les actions connues (SEC-003).
        $this->permissions = array_intersect_key($this->permissions, DonneesDemoAcces::actions());

        // TODO lot 1 : Action EnregistrerPermissionsProfil (portée choisie, transaction, audit).
        session()->flash('statut', 'Permissions enregistrées (maquette : rien n’est enregistré).');
    }

    public function render(): View
    {
        return view('livewire.administration.acces.permissions-profil', [
            'fiche' => DonneesDemoAcces::profil($this->profil),
            'actions' => DonneesDemoAcces::actions(),
            'maquette' => DonneesDemoAcces::permissions($this->profil) !== null,
        ]);
    }
}

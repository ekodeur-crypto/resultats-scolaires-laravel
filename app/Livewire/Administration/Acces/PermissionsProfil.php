<?php

namespace App\Livewire\Administration\Acces;

use App\Actions\Administration\Profils\AppliquerDroitsProfil;
use App\Actions\Administration\Profils\PreparerDroitsProfil;
use App\Enums\StatutVersion;
use App\Livewire\Concerns\AfficheMessages;
use App\Models\ProfilAdministratif;
use App\Support\Autorisation\MatricePermissions;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Permissions d'un profil administratif (F-ADM-003, RB-ADM-005, SEC-001, SEC-004).
 * Préparer n'applique rien ; appliquer change les comptes du profil.
 */
#[Title('Permissions du profil')]
class PermissionsProfil extends Component
{
    use AfficheMessages;

    #[Locked]
    public int $profilId;

    /** @var array<string, bool> */
    public array $permissions = [];

    public string $portee = 'futurs';

    public function mount(string $profil): void
    {
        $this->profilId = (int) $profil;
        $fiche = $this->fiche();
        $enVigueur = $fiche->versions()->where('statut', StatutVersion::Brouillon)->latest('numero')->first()
            ?? $fiche->versionAppliquee;
        $accordees = $enVigueur?->permissions()->pluck('name')->all() ?? $fiche->role->permissions()->pluck('name')->all();

        foreach (array_keys($this->actionsPossibles()) as $permission) {
            $this->permissions[$permission] = in_array($permission, $accordees, true);
        }
    }

    public function enregistrer(PreparerDroitsProfil $preparer, AppliquerDroitsProfil $appliquer): void
    {
        $this->authorize('profils.modifier');
        $this->validate([
            'portee' => ['required', 'in:existants,futurs'],
        ], [
            'portee.in' => 'Choisissez si le changement s’applique aux utilisateurs existants.',
        ]);

        $choisies = array_keys(array_filter($this->permissions));
        $choisies = array_values(array_intersect($choisies, array_keys($this->actionsPossibles())));

        $this->executerOperation(function () use ($preparer, $appliquer, $choisies): void {
            $version = $preparer->executer(auth()->user(), $this->fiche(), $choisies);

            if ($this->portee === 'existants') {
                $appliquer->executer(auth()->user(), $version);
            }
        });

        session()->flash('statut', $this->portee === 'existants'
            ? 'Permissions appliquées aux comptes de ce profil.'
            : 'Permissions préparées. Les comptes actuels ne changent pas tant qu’elles ne sont pas appliquées.');
    }

    public function render(): View
    {
        $fiche = $this->fiche();

        return view('livewire.administration.acces.permissions-profil', [
            'fiche' => ['id' => $fiche->id, 'nom' => $fiche->nom, 'description' => $fiche->description],
            'actions' => $this->actionsPossibles(),
        ]);
    }

    private function fiche(): ProfilAdministratif
    {
        return ProfilAdministratif::query()->with(['role', 'versionAppliquee'])->findOrFail($this->profilId);
    }

    /** @return array<string, array{libelle: string, sensible: bool}> */
    private function actionsPossibles(): array
    {
        $actions = [];

        foreach (MatricePermissions::descriptions() as $permission => $libelle) {
            if (in_array(MatricePermissions::niveau($permission, 'administrateur_delegue'), ['A', 'C'], true)) {
                $actions[$permission] = [
                    'libelle' => $libelle,
                    'sensible' => MatricePermissions::niveau($permission, 'administrateur_delegue') === 'C',
                ];
            }
        }

        return $actions;
    }
}

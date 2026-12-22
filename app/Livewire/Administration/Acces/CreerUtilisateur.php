<?php

namespace App\Livewire\Administration\Acces;

use App\Actions\Administration\Comptes\CreerCompte;
use App\Livewire\Concerns\SaisieCompte;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Création d'un compte (maquette « Nouvel utilisateur », F-ADM-002). Pas d'invitation par courriel, qui est
 * facultatif : l'administration remet un mot de passe provisoire (MCD H1 et Q2). Les comptes élève et parent
 * se créent depuis leur dossier (lot 3).
 */
#[Title('Nouvel utilisateur')]
class CreerUtilisateur extends Component
{
    use SaisieCompte;

    /** Profil => [libellé, permission propre] (MP-001 § 3.1, AUT-009). Le premier est proposé par défaut (RB-ADM-003). */
    private const PROFILS = [
        'enseignant' => ['Enseignant', 'utilisateurs.creer_enseignant'],
        'administrateur_delegue' => ['Administrateur délégué', 'utilisateurs.creer_administrateur'],
    ];

    public string $profil = '';

    /** @var array{id: int, nom: string, identifiant: string, motDePasse: string}|null compte créé, montré une seule fois */
    #[Locked]
    public ?array $cree = null;

    public function mount(): void
    {
        $this->profil = array_key_first($this->profils()) ?? '';
    }

    /** @return array<string, string> profils que le compte connecté peut créer */
    private function profils(): array
    {
        return array_map(
            fn (array $profil): string => $profil[0],
            array_filter(self::PROFILS, fn (array $profil): bool => auth()->user()->can($profil[1])),
        );
    }

    public function creer(CreerCompte $creerCompte): void
    {
        // Un profil inconnu passe à la validation ; un profil connu exige sa permission.
        if (isset(self::PROFILS[$this->profil])) {
            $this->authorize(self::PROFILS[$this->profil][1]);
        }

        $donnees = $this->validerCompte(autresRegles: ['profil' => ['required', 'in:'.implode(',', array_keys($this->profils()))]]);

        [$compte, $motDePasse] = $creerCompte->executer(auth()->user(), $donnees, $this->profil, self::PROFILS[$this->profil][1]);

        $this->cree = ['id' => $compte->id, 'nom' => $compte->name, 'identifiant' => $compte->identifiant, 'motDePasse' => $motDePasse];
    }

    public function autre(): void
    {
        $this->reset();
        $this->mount();
    }

    public function render(): View
    {
        return view('livewire.administration.acces.creer-utilisateur', ['profils' => $this->profils()]);
    }
}

<?php

namespace App\Livewire\Administration\Acces;

use App\Actions\Administration\Comptes\ChangerStatutCompte;
use App\Actions\Administration\Comptes\ReinitialiserAcces;
use App\Enums\StatutCompte;
use App\Livewire\Concerns\AfficheMessages;
use App\Models\Delegation;
use App\Models\User;
use App\Support\Audit\ConsultationJournal;
use App\Support\Autorisation\Espaces;
use App\Support\Navigation;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Fiche d'un compte (maquette « Détail utilisateur », F-ADM-002) : statut, accès, dernières opérations.
 * Un compte ne se supprime jamais. Chaque action repasse par UserPolicy (SEC-002, SEC-003).
 */
class FicheUtilisateur extends Component
{
    use AfficheMessages;

    private const ACTIONS = ['activer', 'desactiver', 'suspendre', 'reinitialiser'];

    #[Locked]
    public int $compteId;

    #[Locked]
    public ?string $retour = null;

    #[Locked]
    public ?string $confirmation = null;

    public string $motif = '';

    /** Mot de passe provisoire, montré une seule fois. */
    #[Locked]
    public ?string $motDePasse = null;

    public function mount(int $utilisateur): void
    {
        $this->compteId = $utilisateur;
        $this->compte();
        $reference = request()->query('retour');
        if (is_string($reference) && preg_match('/^[a-zA-Z0-9]{20}-\d{1,2}$/D', $reference)) {
            $this->retour = $reference;
        }
    }

    private function compte(string $capacite = 'consulter'): User
    {
        $compte = User::query()->findOrFail($this->compteId);
        $this->authorize($capacite, $compte);

        return $compte;
    }

    public function demander(string $action): void
    {
        abort_unless(in_array($action, self::ACTIONS, true), 404);
        $this->compte($action === 'reinitialiser' ? 'reinitialiser' : 'changerStatut');

        $this->reset('motif', 'motDePasse');
        $this->resetValidation();
        $this->confirmation = $action;
    }

    public function annuler(): void
    {
        $this->reset('confirmation', 'motif', 'motDePasse');
        $this->resetValidation();
    }

    public function changerStatut(ChangerStatutCompte $changer): void
    {
        $compte = $this->compte('changerStatut');
        $statut = match ($this->confirmation) {
            'activer' => StatutCompte::Actif,
            'desactiver' => StatutCompte::Desactive,
            'suspendre' => StatutCompte::Suspendu,
            default => abort(404),
        };

        $this->validate(['motif' => ['nullable', 'string', 'max:500']]);

        try {
            $changer->executer(auth()->user(), $compte, $statut, trim($this->motif) ?: null);
        } catch (ValidationException $refus) {
            $this->signalerRefus($refus);
        }

        $this->annuler();
        session()->flash('statut', 'Compte '.mb_strtolower($statut->libelle()).'.');
    }

    public function reinitialiser(ReinitialiserAcces $reinitialiser): void
    {
        $compte = $this->compte('reinitialiser');
        abort_unless($this->confirmation === 'reinitialiser', 404);

        $this->motDePasse = $reinitialiser->executer(auth()->user(), $compte);
        $this->confirmation = null;
    }

    public function render(): View
    {
        $compte = $this->compte()->load(['roles', 'permissions', 'delegationsRecues.permissions']);
        $espaces = Espaces::pour($compte);

        return view('livewire.administration.acces.fiche-utilisateur', [
            'compte' => $compte,
            'profils' => Espaces::profils($compte),
            'espaces' => collect(Navigation::espaces())->whereIn('cle', $espaces)->pluck('titre')->implode(', '),
            'permissions' => $compte->permissions
                ->concat($compte->delegationsRecues->filter(fn (Delegation $d): bool => $d->estActive())->flatMap->permissions)
                ->pluck('description')->unique()->sort()->values(),
            'operations' => ConsultationJournal::autorise(auth()->user())
                ? ConsultationJournal::operations(auth()->user())
                    ->where(fn ($q) => $q->where('user_id', $compte->id)->orWhere('ressource', "utilisateur:{$compte->id}"))
                    ->limit(10)->get()
                : null,
        ])->title($compte->name);
    }
}

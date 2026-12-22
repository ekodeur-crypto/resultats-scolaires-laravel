<?php

namespace App\Livewire\Administration\Acces;

use App\Enums\StatutCompte;
use App\Livewire\Concerns\OngletsProteges;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\DonneesDemoAcces;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Accès : utilisateurs, profils et délégations, en trois onglets (maquettes « Utilisateurs », « Profils »,
 * « Délégations »). Les utilisateurs sont réels (F-ADM-002) ; profils et délégations sont encore des données de
 * démonstration. L'onglet est dans l'adresse (?onglet=profils).
 */
#[Title('Accès')]
class GestionAcces extends Component
{
    use OngletsProteges, WithPagination;

    private const PROFILS = [
        'proviseur' => 'Proviseur',
        'administrateur_delegue' => 'Administrateur délégué',
        'enseignant' => 'Enseignant',
        'parent' => 'Parent',
        'eleve' => 'Élève',
    ];

    #[Url(as: 'onglet')]
    public string $onglet = 'utilisateurs';

    public string $recherche = '';

    public string $profil = 'tous';

    public string $etat = 'tous';

    /** @return array<string, array{string, string}> */
    private function ongletsPossibles(): array
    {
        return [
            'utilisateurs' => ['Utilisateurs', 'utilisateurs.consulter'],
            'profils' => ['Profils', 'profils.modifier'],
            'delegations' => ['Délégations', 'permissions.deleguer'],
        ];
    }

    public function render(): View
    {
        $this->cadrerOnglet();

        $compte = auth()->user();

        return view('livewire.administration.acces.gestion-acces', [
            'onglets' => $this->onglets(),
            'utilisateurs' => $this->onglet === 'utilisateurs' ? $this->utilisateurs($compte) : null,
            'profils' => DonneesDemoAcces::listeProfils(),
            'delegations' => DonneesDemoAcces::delegations(),
            'optionsProfils' => ['tous' => 'Tous les profils'] + self::PROFILS,
            'optionsEtats' => ['tous' => 'Tous les états'] + array_column(
                array_map(fn (StatutCompte $s): array => [$s->value, $s->libelle()], StatutCompte::cases()),
                1,
                0,
            ),
        ]);
    }

    /** Comptes du périmètre, filtrés dans la requête (SEC-003). */
    private function utilisateurs(User $compte): LengthAwarePaginator
    {
        $recherche = '%'.addcslashes(trim($this->recherche), '%_\\').'%';

        return Autorisation::limiter(User::query(), $compte, 'utilisateurs.consulter')
            ->with('roles')
            ->when(trim($this->recherche) !== '', fn (Builder $q) => $q->where(fn (Builder $r) => $r
                ->whereLike('name', $recherche)->orWhereLike('identifiant', $recherche)->orWhereLike('email', $recherche)))
            ->when(isset(self::PROFILS[$this->profil]), fn (Builder $q) => $q->whereRelation('roles', 'name', $this->profil))
            ->when(StatutCompte::tryFrom($this->etat), fn (Builder $q, StatutCompte $statut) => $q->where('statut', $statut))
            ->orderBy('name')->orderBy('id')
            ->paginate(20);
    }

    /** Un nouveau filtre repart de la première page. */
    public function updated(string $propriete): void
    {
        if (in_array($propriete, ['recherche', 'profil', 'etat'], true)) {
            $this->resetPage();
        }
    }
}

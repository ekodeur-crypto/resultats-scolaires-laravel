<?php

namespace App\Livewire\Administration\Acces;

use App\Actions\Administration\Droits\DeleguerPermissions;
use App\Actions\Administration\Droits\RevoquerDelegation;
use App\Actions\Administration\Profils\CreerProfil;
use App\Enums\EtatDelegation;
use App\Enums\StatutCompte;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Livewire\Concerns\OngletsProteges;
use App\Livewire\Concerns\RetourListe;
use App\Models\ClasseAnnuelle;
use App\Models\Delegation;
use App\Models\ProfilAdministratif;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Autorisation\Cible;
use App\Support\Autorisation\MatricePermissions;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Accès : utilisateurs, profils et délégations (F-ADM-002 à 004, SEC-008). */
#[Title('Accès')]
class GestionAcces extends Component
{
    use AnneeDeTravail, OngletsProteges, RetourListe;

    private const FILTRES = ['recherche', 'profil', 'etat'];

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

    public bool $formulaireProfil = false;

    public bool $formulaireDelegation = false;

    public string $nomProfil = '';

    public string $descriptionProfil = '';

    public string $permissionProfil = '';

    public string $delegataire = '';

    public string $permissionDelegation = '';

    public string $classeDelegation = '';

    public string $motifDelegation = '';

    public string $finDelegation = '';

    public string $motifRevocation = '';

    #[Locked]
    public ?int $delegationARevoquer = null;

    /** @return array<string, array{string, string}> */
    private function ongletsPossibles(): array
    {
        return [
            'utilisateurs' => ['Utilisateurs', 'utilisateurs.consulter'],
            'profils' => ['Profils', 'profils.modifier'],
            'delegations' => ['Délégations', 'permissions.deleguer'],
        ];
    }

    public function ouvrirProfil(): void
    {
        $this->authorize('profils.creer');
        $this->formulaireProfil = true;
    }

    public function annulerProfil(): void
    {
        $this->authorize('profils.creer');
        $this->reset('formulaireProfil', 'nomProfil', 'descriptionProfil', 'permissionProfil');
        $this->resetValidation();
    }

    public function creerProfil(CreerProfil $creation): void
    {
        $this->authorize('profils.creer');
        $this->validate([
            'nomProfil' => ['required', 'string', 'max:120'],
            'permissionProfil' => ['required', 'string'],
        ], [
            'nomProfil.required' => 'Indiquez le nom du profil.',
            'permissionProfil.required' => 'Choisissez au moins une permission de départ.',
        ]);

        $profil = $creation->executer(auth()->user(), $this->nomProfil, $this->descriptionProfil ?: null, [$this->permissionProfil]);
        $this->redirectRoute('administration.acces.profils.permissions', $profil->id);
    }

    public function ouvrirDelegation(): void
    {
        $this->authorize('permissions.deleguer');
        $this->formulaireDelegation = true;
    }

    public function annulerDelegation(): void
    {
        $this->authorize('permissions.deleguer');
        $this->reset('formulaireDelegation', 'delegataire', 'permissionDelegation', 'classeDelegation', 'motifDelegation', 'finDelegation');
        $this->resetValidation();
    }

    public function creerDelegation(DeleguerPermissions $delegation): void
    {
        $this->authorize('permissions.deleguer');
        $this->validate([
            'delegataire' => ['required', 'integer'],
            'permissionDelegation' => ['required', 'string'],
            'motifDelegation' => ['required', 'string', 'min:3'],
            'finDelegation' => ['nullable', 'date'],
        ], [
            'delegataire.required' => 'Choisissez le compte qui reçoit les droits.',
            'permissionDelegation.required' => 'Choisissez la permission.',
            'motifDelegation.required' => 'Le motif est obligatoire.',
        ]);

        $compte = User::query()->findOrFail((int) $this->delegataire);
        $cibles = $this->classeDelegation === ''
            ? [Cible::etablissement()]
            : [Cible::sur(ClasseAnnuelle::query()->findOrFail((int) $this->classeDelegation))];

        $this->executerOperation(fn () => $delegation->executer(
            auth()->user(),
            $compte,
            [$this->permissionDelegation],
            $cibles,
            $this->motifDelegation,
            now(),
            $this->finDelegation === '' ? null : now()->parse($this->finDelegation)->endOfDay(),
        ));

        $this->annulerDelegation();
        session()->flash('statut', 'Délégation enregistrée.');
    }

    public function ouvrirRevocation(int $id): void
    {
        $this->authorize('permissions.deleguer');
        $this->delegationARevoquer = $id;
        $this->motifRevocation = '';
    }

    public function annulerRevocation(): void
    {
        $this->authorize('permissions.deleguer');
        $this->reset('delegationARevoquer', 'motifRevocation');
        $this->resetValidation();
    }

    public function revoquer(RevoquerDelegation $revocation): void
    {
        $this->authorize('permissions.deleguer');
        $this->validate(['motifRevocation' => ['required', 'string', 'min:3']], [
            'motifRevocation.required' => 'Indiquez le motif de la révocation.',
        ]);

        $this->executerOperation(fn () => $revocation->executer(auth()->user(), Delegation::query()->findOrFail((int) $this->delegationARevoquer), $this->motifRevocation));
        $this->annulerRevocation();
        session()->flash('statut', 'Délégation révoquée.');
    }

    public function render(): View
    {
        $this->cadrerOnglet();
        $compte = auth()->user();
        $deleguer = $this->onglet === 'delegations' && $this->formulaireDelegation;
        $annee = $deleguer ? $this->anneeDeTravail() : null;
        $utilisateurs = $this->onglet === 'utilisateurs' ? $this->utilisateurs($compte) : null;

        return view('livewire.administration.acces.gestion-acces', [
            'onglets' => $this->onglets(),
            'utilisateurs' => $utilisateurs,
            'referenceListe' => $this->referenceListe,
            'focusRetour' => $this->focusRetour,
            'profils' => $this->onglet === 'profils' ? $this->profils() : [],
            'delegations' => $this->onglet === 'delegations' ? $this->delegations() : [],
            'optionsProfils' => ['tous' => 'Tous les profils'] + self::PROFILS,
            'optionsEtats' => ['tous' => 'Tous les états'] + array_column(
                array_map(fn (StatutCompte $s): array => [$s->value, $s->libelle()], StatutCompte::cases()),
                1,
                0,
            ),
            'permissionsProfil' => $this->permissionsPourProfil(),
            'comptesDelegation' => $deleguer ? User::query()->where('id', '!=', $compte->id)->orderBy('name')->pluck('name', 'id')->all() : [],
            'permissionsDelegation' => MatricePermissions::descriptions(),
            'classesDelegation' => $annee === null ? [] : ClasseAnnuelle::query()->where('annee_scolaire_id', $annee->id)->orderBy('libelle')->pluck('libelle', 'id')->all(),
        ]);
    }

    /** Comptes du périmètre, filtrés dans la requête (SEC-003). */
    private function utilisateurs(User $compte): LengthAwarePaginator
    {
        $recherche = '%'.addcslashes(trim($this->recherche), '%_\\').'%';

        $comptes = Autorisation::limiter(User::query(), $compte, 'utilisateurs.consulter')
            ->with('roles')
            ->when(trim($this->recherche) !== '', fn (Builder $q) => $q->where(fn (Builder $r) => $r
                ->whereLike('name', $recherche)->orWhereLike('identifiant', $recherche)->orWhereLike('email', $recherche)))
            ->when(isset(self::PROFILS[$this->profil]), fn (Builder $q) => $q->whereRelation('roles', 'name', $this->profil))
            ->when(StatutCompte::tryFrom($this->etat), fn (Builder $q, StatutCompte $statut) => $q->where('statut', $statut))
            ->orderBy('name')->orderBy('id');

        return $this->paginerListe($comptes, 'utilisateur');
    }

    /** @return list<array{id: int, nom: string, description: string, utilisateurs: int}> */
    private function profils(): array
    {
        return ProfilAdministratif::query()->with('role')->orderBy('nom')->get()
            ->map(fn (ProfilAdministratif $p): array => [
                'id' => $p->id,
                'nom' => $p->nom,
                'description' => $p->description ?: '—',
                'utilisateurs' => $p->role->users()->count(),
            ])->all();
    }

    /** @return list<array<string, mixed>> */
    private function delegations(): array
    {
        return Delegation::query()->with(['delegataire', 'permissions', 'perimetres'])->latest('id')->get()
            ->map(function (Delegation $d): array {
                $etat = $d->etat();

                return [
                    'id' => $d->id,
                    'delegue' => $d->delegataire->name,
                    'fonction' => $d->permissions->pluck('name')->map(fn (string $n): string => MatricePermissions::descriptions()[$n] ?? $n)->implode(', '),
                    'perimetre' => $d->perimetres->isEmpty() ? 'Établissement' : $d->perimetres->count().' périmètre(s)',
                    'duree' => $d->debut->format('d/m/Y').($d->fin ? ' → '.$d->fin->format('d/m/Y') : ' → sans date de fin'),
                    'etat' => $etat,
                    'revocable' => in_array($etat, [EtatDelegation::Active, EtatDelegation::AVenir], true),
                ];
            })->all();
    }

    /** @return array<string, string> */
    private function permissionsPourProfil(): array
    {
        $liste = [];

        foreach (MatricePermissions::descriptions() as $permission => $libelle) {
            if (in_array(MatricePermissions::niveau($permission, 'administrateur_delegue'), ['A', 'C'], true)) {
                $liste[$permission] = $libelle;
            }
        }

        return $liste;
    }
}

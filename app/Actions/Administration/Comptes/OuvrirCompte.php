<?php

namespace App\Actions\Administration\Comptes;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\RefuseOperation;
use App\Enums\StatutAssociation;
use App\Enums\StatutEnseignant;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\ParentEleve;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Ouvre le compte de connexion d'un élève, d'un parent ou d'un enseignant depuis son dossier (F-ADM-005, F-PAR-003,
 * RB-ADM-001, RB-PAR-004). L'élève se connecte avec son matricule, le parent avec son téléphone (MCD Q2).
 */
final class OuvrirCompte
{
    use EnregistreAvecAudit, RefuseOperation;

    public function __construct(private readonly CreerCompte $creer) {}

    /**
     * @param  ?string  $identifiant  pour un enseignant seulement
     * @return array{0: User, 1: string} le compte et son mot de passe provisoire, montré une seule fois
     */
    public function executer(User $auteur, Eleve|ParentEleve|Enseignant $personne, ?string $identifiant = null): array
    {
        [$permission, $role] = match ($personne::class) {
            Eleve::class => ['utilisateurs.creer_compte_eleve', 'eleve'],
            ParentEleve::class => ['utilisateurs.creer_compte_parent', 'parent'],
            Enseignant::class => ['utilisateurs.creer_enseignant', 'enseignant'],
        };
        Autorisation::exiger($auteur, $permission, $personne);

        return DB::transaction(function () use ($auteur, $personne, $identifiant, $permission, $role): array {
            $dossier = $personne->newQuery()->lockForUpdate()->findOrFail($personne->getKey());

            if ($dossier->user_id !== null) {
                $this->refuser('compte', 'Cette personne a déjà un compte.');
            }

            $identifiant = match (true) {
                $dossier instanceof Eleve => $this->identifiantEleve($dossier),
                $dossier instanceof ParentEleve => $this->identifiantParent($dossier),
                default => $this->identifiantEnseignant($dossier, $identifiant),
            };

            if (User::query()->whereRaw('lower(identifiant) = ?', [Str::lower($identifiant)])->exists()) {
                $this->refuser('identifiant', "L’identifiant {$identifiant} est déjà pris par un autre compte.");
            }

            // Un courriel ne sert qu'à un compte : des parents ou des frères et sœurs peuvent partager le même.
            $courriel = blank($dossier->courriel) ? null : Str::lower($dossier->courriel);
            $partage = $courriel !== null && User::query()->whereRaw('lower(email) = ?', [$courriel])->exists();

            [$compte, $motDePasse] = $this->creer->executer($auteur, [
                'name' => $dossier->nomComplet(),
                'identifiant' => $identifiant,
                'email' => $partage ? null : $courriel,
                'telephone' => $dossier->telephone,
            ], $role, $permission);

            $this->enregistrer($auteur, $dossier, ['user_id' => $compte->id], $permission);

            return [$compte, $motDePasse];
        });
    }

    private function identifiantEleve(Eleve $eleve): string
    {
        if ($eleve->fusionne_dans_id !== null) {
            $this->refuser('compte', 'Ce dossier a été fusionné avec un autre.');
        }

        return $eleve->matricule;
    }

    private function identifiantParent(ParentEleve $parent): string
    {
        if (! $parent->associations()->where('statut', StatutAssociation::Active)->exists()) {
            $this->refuser('compte', 'Associez d’abord ce parent à un élève.');
        }

        return blank($parent->telephone)
            ? $this->refuser('telephone', 'Indiquez d’abord le téléphone du parent : c’est son identifiant.')
            : str_replace(' ', '', $parent->telephone);
    }

    private function identifiantEnseignant(Enseignant $enseignant, ?string $identifiant): string
    {
        if ($enseignant->statut !== StatutEnseignant::Actif) {
            $this->refuser('compte', 'Cet enseignant est inactif.');
        }

        return Validator::make(['identifiant' => $identifiant], [
            'identifiant' => ['bail', 'required', 'string', 'min:3', 'max:190', 'regex:/^[A-Za-z0-9+][A-Za-z0-9@._+-]*$/D'],
        ])->validate()['identifiant'];
    }
}

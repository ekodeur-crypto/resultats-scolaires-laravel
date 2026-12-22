<?php

namespace App\Actions\Administration\Comptes;

use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\MotDePasseProvisoire;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Crée un compte individuel avec un mot de passe provisoire (F-ADM-002, RB-ADM-001, MCD H1 et Q2). */
final class CreerCompte
{
    /**
     * @param  array{name: string, identifiant: string, email: ?string, telephone: ?string}  $donnees
     * @param  string  $operation  permission exercée, reprise au journal
     * @return array{0: User, 1: string} le compte et son mot de passe provisoire, montré une seule fois
     */
    public function executer(User $auteur, array $donnees, string $role, string $operation): array
    {
        $motDePasse = MotDePasseProvisoire::generer();

        $compte = DB::transaction(function () use ($auteur, $donnees, $role, $operation, $motDePasse): User {
            $compte = new User([...$donnees, 'identifiant' => Str::lower($donnees['identifiant']), 'password' => $motDePasse]);
            $compte->forceFill(['doit_changer_mot_de_passe' => true])->save();
            $compte->assignRole($role);

            Journal::operation($operation, "utilisateur:{$compte->id}", $auteur, nouvelle: [
                ...$compte->only(['name', 'identifiant', 'email', 'telephone']),
                'role' => $role,
            ]);

            return $compte;
        });

        return [$compte, $motDePasse];
    }
}

<?php

namespace App\Actions\Administration\Comptes;

use App\Models\User;
use App\Support\Audit\Journal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Le titulaire du compte choisit son mot de passe : première connexion ou lien reçu par courriel (F-ADM-002). */
final class ChoisirMotDePasse
{
    public function executer(User $compte, string $motDePasse): void
    {
        DB::transaction(function () use ($compte, $motDePasse): void {
            $compte->forceFill([
                'password' => $motDePasse,
                'doit_changer_mot_de_passe' => false,
                'remember_token' => Str::random(60),
            ])->save();

            Journal::operation('utilisateurs.choisir_mot_de_passe', "utilisateur:{$compte->id}", $compte);
        });
    }
}

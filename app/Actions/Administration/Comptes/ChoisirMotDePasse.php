<?php

namespace App\Actions\Administration\Comptes;

use App\Enums\EvenementConnexion;
use App\Models\User;
use App\Support\Audit\Journal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Le titulaire du compte choisit son mot de passe : première connexion ou lien reçu par courriel (F-ADM-002). */
final class ChoisirMotDePasse
{
    /** @param  bool  $parLien  mot de passe oublié : l'événement va aussi au journal des connexions (F-AUD-001) */
    public function executer(User $compte, string $motDePasse, bool $parLien = false): void
    {
        DB::transaction(function () use ($compte, $motDePasse, $parLien): void {
            $compte->forceFill([
                'password' => $motDePasse,
                'doit_changer_mot_de_passe' => false,
                'remember_token' => Str::random(60),
            ])->save();

            Journal::operation('utilisateurs.choisir_mot_de_passe', "utilisateur:{$compte->id}", $compte);

            if ($parLien) {
                Journal::connexion(EvenementConnexion::MotDePasseReinitialise, $compte->identifiant, $compte, request()->ip());
            }
        });
    }
}

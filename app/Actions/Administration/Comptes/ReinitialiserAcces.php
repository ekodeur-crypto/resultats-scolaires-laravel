<?php

namespace App\Actions\Administration\Comptes;

use App\Enums\EvenementConnexion;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\MotDePasseProvisoire;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Remplace le mot de passe par un provisoire (F-ADM-002, MCD Q2). Les sessions ouvertes tombent à leur
 * requête suivante : le mot de passe enregistré en session ne correspond plus (middleware auth.session).
 */
final class ReinitialiserAcces
{
    /** @return string mot de passe provisoire, montré une seule fois et jamais journalisé */
    public function executer(User $auteur, User $compte): string
    {
        $motDePasse = MotDePasseProvisoire::generer();

        DB::transaction(function () use ($auteur, $compte, $motDePasse): void {
            $compte->forceFill([
                'password' => $motDePasse,
                'doit_changer_mot_de_passe' => true,
                'remember_token' => Str::random(60),
            ])->save();

            if ($compte->email !== null) {
                DB::table('password_reset_tokens')->where('email', $compte->email)->delete();
            }

            Journal::operation('utilisateurs.reinitialiser_acces', "utilisateur:{$compte->id}", $auteur);
            Journal::connexion(EvenementConnexion::MotDePasseReinitialise, $compte->identifiant, $compte, request()->ip());
        });

        return $motDePasse;
    }
}

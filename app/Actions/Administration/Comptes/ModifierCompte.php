<?php

namespace App\Actions\Administration\Comptes;

use App\Models\User;
use App\Support\Audit\Journal;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Modifie les informations d'un compte et garde l'ancienne valeur au journal (F-ADM-002, RB-AUD-002). */
final class ModifierCompte
{
    /** @param  array{name: string, identifiant: string, email: ?string, telephone: ?string}  $donnees */
    public function executer(User $auteur, User $compte, array $donnees): void
    {
        DB::transaction(function () use ($auteur, $compte, $donnees): void {
            $compte->fill([...$donnees, 'identifiant' => Str::lower($donnees['identifiant'])]);
            $nouvelles = $compte->getDirty();

            if ($nouvelles === []) {
                return;
            }

            $anciennes = Arr::only($compte->getOriginal(), array_keys($nouvelles));
            $compte->save();

            // Un lien de réinitialisation déjà envoyé à l'ancienne adresse ne doit plus servir.
            if (($anciennes['email'] ?? null) !== null) {
                DB::table('password_reset_tokens')->where('email', $anciennes['email'])->delete();
            }

            Journal::operation('utilisateurs.modifier', "utilisateur:{$compte->id}", $auteur, $anciennes, $nouvelles);
        });
    }
}

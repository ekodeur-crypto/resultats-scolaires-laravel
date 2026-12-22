<?php

namespace App\Actions\Administration\Comptes;

use App\Enums\StatutCompte;
use App\Models\User;
use App\Support\Audit\Journal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Active, désactive ou suspend un compte ; son historique reste (F-ADM-002, SEC-007). */
final class ChangerStatutCompte
{
    /** @throws ValidationException */
    public function executer(User $auteur, User $compte, StatutCompte $statut, ?string $motif = null): void
    {
        DB::transaction(function () use ($auteur, $compte, $statut, $motif): void {
            $proviseursActifs = User::role('proviseur')->where('statut', StatutCompte::Actif)->lockForUpdate()->pluck('id');
            $compte->refresh();

            if ($compte->statut === $statut) {
                return;
            }

            if ($statut !== StatutCompte::Actif && $proviseursActifs->all() === [$compte->id]) {
                throw ValidationException::withMessages(['statut' => 'C’est le seul compte proviseur actif : il doit le rester.']);
            }

            $ancien = $compte->statut;
            $compte->forceFill(['statut' => $statut])->save();

            Journal::operation(match ($statut) {
                StatutCompte::Actif => 'utilisateurs.activer',
                StatutCompte::Desactive => 'utilisateurs.desactiver',
                StatutCompte::Suspendu => 'utilisateurs.suspendre',
            }, "utilisateur:{$compte->id}", $auteur, ['statut' => $ancien->value], ['statut' => $statut->value], $motif);
        });
    }
}

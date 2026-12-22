<?php

namespace App\Actions\Administration\Droits;

use App\Enums\EtatDelegation;
use App\Models\Delegation;
use App\Models\Perimetre;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Transmission;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/** Met fin tout de suite à une délégation : par son auteur ou par le proviseur (RB-ADM-004, SEC-008). */
final class RevoquerDelegation
{
    public function executer(User $auteur, Delegation $delegation, string $motif): void
    {
        $actuel = $auteur->fresh();

        if (! $actuel->estActif() || (! $actuel->hasRole('proviseur') && $delegation->delegant_id !== $actuel->id)) {
            throw new AuthorizationException('Seul l’auteur de la délégation ou le proviseur peut la révoquer.');
        }

        $motif = trim($motif);
        Transmission::exiger($motif !== '', 'motif', 'Indiquez le motif de la révocation.');

        DB::transaction(function () use ($auteur, $delegation, $motif): void {
            $ligne = Delegation::query()->whereKey($delegation->id)->lockForUpdate()->firstOrFail();
            $etat = $ligne->etat();
            Transmission::exiger(in_array($etat, [EtatDelegation::Active, EtatDelegation::AVenir], true), 'delegation', 'Cette délégation est déjà terminée.');

            $ligne->update(['revoquee_le' => now(), 'motif_revocation' => $motif]);
            $ligne->perimetres()->whereNull('revoque_le')->get()->each(fn (Perimetre $p) => $p->update(['revoque_le' => now()]));

            Journal::operation('permissions.revoquer_delegation', "delegation:{$ligne->id}", $auteur,
                ['etat' => $etat->value], ['etat' => EtatDelegation::Revoquee->value], $motif);
        });

        $delegation->refresh();
    }
}

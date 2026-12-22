<?php

namespace App\Actions\Administration\Droits;

use App\Models\Delegation;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Cible;
use App\Support\Autorisation\Transmission;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** Prête des permissions à un autre compte, avec une date de fin si c'est temporaire (F-ADM-004, SEC-008, MCD Q3). */
final class DeleguerPermissions
{
    /**
     * @param  list<string>  $permissions
     * @param  list<Cible>  $cibles
     */
    public function executer(User $auteur, User $delegataire, array $permissions, array $cibles, string $motif, ?CarbonInterface $debut = null, ?CarbonInterface $fin = null): Delegation
    {
        $debut ??= now();
        $motif = trim($motif);
        $permissions = array_values(array_unique($permissions));

        Transmission::autoriser($auteur, 'permissions.deleguer', $delegataire, $permissions, $cibles, $fin);
        Transmission::valider($delegataire, $cibles, $debut, $fin);
        Transmission::validerPourCompte($delegataire, $permissions);
        Transmission::exiger($motif !== '', 'motif', 'Indiquez le motif de la délégation.');

        $delegation = DB::transaction(function () use ($auteur, $delegataire, $permissions, $cibles, $motif, $debut, $fin): Delegation {
            $delegation = Delegation::query()->create([
                'delegant_id' => $auteur->id, 'delegataire_id' => $delegataire->id,
                'motif' => $motif, 'debut' => $debut, 'fin' => $fin,
            ]);
            $delegation->permissions()->sync(Transmission::identifiants($permissions));
            Transmission::ouvrir($delegataire, ['delegation_id' => $delegation->id], $cibles, $debut, $fin, $motif);

            Journal::operation('permissions.deleguer', "delegation:{$delegation->id}", $auteur, nouvelle: [
                'delegataire' => "utilisateur:{$delegataire->id}", 'permissions' => $permissions,
                'perimetres' => Transmission::libelles($cibles),
                'debut' => $debut->toDateTimeString(), 'fin' => $fin?->toDateTimeString(),
            ], motif: $motif);

            return $delegation;
        });

        $delegataire->unsetRelations();

        return $delegation;
    }
}

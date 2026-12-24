<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Cible;
use App\Support\Autorisation\Transmission;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

/**
 * Donne ou retire le droit de restaurer à une personne nommée (RB-SAU-005, décision 0016, V3). Ce droit n'est à personne
 * au départ : il ne peut donc pas s'accorder depuis la plateforme. MP-001 § 3.17 ne l'ouvre qu'au profil proviseur.
 */
#[Signature('sauvegardes:autoriser-restauration {identifiant : Identifiant de connexion} {--retirer : Retire le droit}')]
#[Description('Autorise une personne à restaurer une sauvegarde')]
class AutoriserRestauration extends Command
{
    private const DROIT = 'sauvegardes.restaurer';

    public function handle(): int
    {
        $compte = User::query()->where('identifiant', $this->argument('identifiant'))->first();

        if ($compte === null) {
            $this->error('Aucun compte avec cet identifiant.');

            return self::FAILURE;
        }

        $retirer = (bool) $this->option('retirer');

        try {
            if (! $retirer) {
                Transmission::validerPourCompte($compte, [self::DROIT]);
                Transmission::valider($compte, [Cible::etablissement()], now(), null);
            }
        } catch (ValidationException $refus) {
            $this->error($refus->getMessage());

            return self::FAILURE;
        }

        DB::transaction(function () use ($compte, $retirer): void {
            $droit = Permission::findByName(self::DROIT, 'web');

            if ($retirer) {
                $compte->revokePermissionTo($droit);
                $compte->perimetres()->where('permission_id', $droit->id)->whereNull('revoque_le')->update(['revoque_le' => now()]);
            } else {
                $compte->givePermissionTo($droit);
                Transmission::ouvrir($compte, ['permission_id' => $droit->id], [Cible::etablissement()], now(), null, 'Accordé depuis le serveur');
            }

            Journal::operation($retirer ? 'sauvegardes.retirer_autorisation' : 'sauvegardes.autoriser_restauration', "utilisateur:{$compte->id}", null);
        });
        $this->info($retirer ? 'Droit de restaurer retiré.' : "{$compte->name} peut maintenant restaurer une sauvegarde.");

        return self::SUCCESS;
    }
}

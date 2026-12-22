<?php

namespace App\Support\Audit;

use App\Enums\EvenementConnexion;
use App\Enums\ResultatOperation;
use App\Models\JournalAudit;
use App\Models\JournalConnexion;
use App\Models\User;
use App\Support\Autorisation\MatricePermissions;

/** Écrit les journaux (RB-AUD-001, RB-AUD-002, F-AUD-001). Ne jamais y mettre un mot de passe. */
final class Journal
{
    /**
     * @param  array<string, mixed>|null  $ancienne
     * @param  array<string, mixed>|null  $nouvelle
     */
    public static function operation(
        string $operation,
        string $ressource,
        ?User $auteur,
        ?array $ancienne = null,
        ?array $nouvelle = null,
        ?string $motif = null,
        ResultatOperation $resultat = ResultatOperation::Reussi,
    ): JournalAudit {
        return JournalAudit::create([
            'user_id' => $auteur?->id,
            'date' => now(),
            'operation' => $operation,
            'ressource' => $ressource,
            'ancienne_valeur' => $ancienne,
            'nouvelle_valeur' => $nouvelle,
            'motif' => $motif,
            'resultat' => $resultat,
        ]);
    }

    /** Libellé d'une opération : celui de la permission exercée, sinon celui d'une opération propre au journal. */
    public static function libelle(string $operation): string
    {
        return MatricePermissions::descriptions()[$operation] ?? match ($operation) {
            'utilisateurs.activer' => 'Activer un compte',
            'utilisateurs.suspendre' => 'Suspendre un compte',
            'utilisateurs.choisir_mot_de_passe' => 'Choisir son mot de passe',
            'utilisateurs.creer_proviseur' => 'Créer le premier proviseur',
            'profils.preparer' => 'Préparer les droits d’un profil',
            'profils.appliquer' => 'Appliquer les droits d’un profil',
            'profils.activer' => 'Activer un profil',
            'profils.desactiver' => 'Désactiver un profil',
            'profils.attribuer' => 'Attribuer un profil',
            'profils.retirer' => 'Retirer un profil',
            'permissions.retirer' => 'Retirer une permission',
            'permissions.revoquer_delegation' => 'Révoquer une délégation',
            'configuration.valider_parametres' => 'Mettre en vigueur des paramètres',
            'annees.valider_reprise' => 'Valider la reprise d’une configuration',
            'annees.annuler_reprise' => 'Annuler la reprise d’une configuration',
            default => $operation,
        };
    }

    public static function connexion(EvenementConnexion $evenement, string $identifiant, ?User $compte, ?string $ip): JournalConnexion
    {
        return JournalConnexion::create([
            'user_id' => $compte?->id,
            'date' => now(),
            'identifiant_saisi' => $identifiant,
            'evenement' => $evenement,
            'adresse_ip' => $ip,
        ]);
    }
}

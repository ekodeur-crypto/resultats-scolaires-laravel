<?php

namespace App\Support\Autorisation;

use App\Models\ProfilAdministratif;
use App\Models\User;

/**
 * Espaces ouverts à un compte selon ses rôles (RB-ADM-006). Entrer dans un espace ne donne aucun
 * droit sur ses données : chaque opération garde sa Policy (SEC-002).
 */
final class Espaces
{
    private const ROLES = [
        'administration' => ['proviseur', 'administrateur_delegue'],
        'enseignant' => ['enseignant'],
        'parent' => ['parent'],
        'eleve' => ['eleve'],
    ];

    private const LIBELLES = [
        'enseignant' => 'Enseignant',
        'parent' => 'Parent',
        'eleve' => 'Élève',
    ];

    public static function autorise(User $compte, string $espace): bool
    {
        return $compte->hasAnyRole(self::ROLES[$espace])
            || ($espace === 'administration' && self::profilAdministratif($compte) !== null);
    }

    /** @return list<string> clés des espaces ouverts à ce compte */
    public static function pour(User $compte): array
    {
        return array_values(array_filter(
            array_keys(self::ROLES),
            fn (string $espace): bool => self::autorise($compte, $espace),
        ));
    }

    /**
     * Identité affichée dans le gabarit d'un espace.
     *
     * @return array{nom: string, initiales: string, role: string}
     */
    public static function identite(User $compte, string $espace): array
    {
        $mots = preg_split('/\s+/', trim($compte->name), -1, PREG_SPLIT_NO_EMPTY);

        return [
            'nom' => $compte->name,
            'initiales' => mb_strtoupper(implode('', array_map(fn (string $mot): string => mb_substr($mot, 0, 1), array_slice($mots, 0, 2)))),
            'role' => self::LIBELLES[$espace] ?? match (true) {
                $compte->hasRole('proviseur') => 'Proviseur',
                default => self::profilAdministratif($compte)?->nom ?? 'Administrateur délégué',
            },
        ];
    }

    /** Profil administratif actif (censeur, secrétaire…) porté par l'un des rôles du compte. */
    private static function profilAdministratif(User $compte): ?ProfilAdministratif
    {
        return ProfilAdministratif::query()
            ->where('actif', true)
            ->whereIn('role_id', $compte->roles->pluck('id'))
            ->first();
    }
}

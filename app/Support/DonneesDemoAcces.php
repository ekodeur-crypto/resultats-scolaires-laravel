<?php

namespace App\Support;

/**
 * DONNÉES DE MAQUETTE de la gestion des accès : profils, permissions, délégations
 * (maquettes « Profils » à « Délégations ») — à supprimer avec les vrais modèles (lot 1).
 * Courriels, téléphones et dates sont fictifs.
 *
 * Les profils et les permissions sont ceux de la maquette ; la liste réelle (actions, modèles de
 * permissions) vient de MP-001 (voir ETAT.md).
 */
final class DonneesDemoAcces
{
    /** @return list<array{cle: string, nom: string, description: string, utilisateurs: int}> */
    public static function listeProfils(): array
    {
        return [
            ['cle' => 'proviseur', 'nom' => 'Proviseur', 'description' => 'Direction de l’établissement', 'utilisateurs' => 1],
            ['cle' => 'delegue', 'nom' => 'Administrateur délégué', 'description' => 'Permissions déléguées par le proviseur', 'utilisateurs' => 2],
            ['cle' => 'enseignant', 'nom' => 'Enseignant', 'description' => 'Saisie dans ses classes', 'utilisateurs' => 18],
            ['cle' => 'parent', 'nom' => 'Parent', 'description' => 'Consultation de ses enfants', 'utilisateurs' => 210],
            ['cle' => 'eleve', 'nom' => 'Élève', 'description' => 'Consultation de ses propres résultats', 'utilisateurs' => 222],
        ];
    }

    /** @return array<string, string>|null */
    public static function profil(string $cle): ?array
    {
        return collect(self::listeProfils())->firstWhere('cle', $cle);
    }

    /**
     * Actions dont les droits se règlent par profil. `sensible` : action dont l'abus est lourd de conséquences.
     * Saisir, contrôler, valider et publier sont des permissions distinctes (SEC-004).
     *
     * @return array<string, array{libelle: string, sensible: bool}>
     */
    public static function actions(): array
    {
        return [
            'saisir_notes' => ['libelle' => 'Saisir des notes', 'sensible' => false],
            'valider_notes' => ['libelle' => 'Valider les notes', 'sensible' => true],
            'verrouiller' => ['libelle' => 'Verrouiller / déverrouiller', 'sensible' => true],
            'corriger_publie' => ['libelle' => 'Corriger un résultat publié', 'sensible' => true],
            'publier' => ['libelle' => 'Publier les résultats', 'sensible' => false],
            'valider_deliberations' => ['libelle' => 'Valider les délibérations', 'sensible' => true],
            'gerer_eleves' => ['libelle' => 'Gérer les élèves', 'sensible' => false],
            'cloturer' => ['libelle' => 'Clôturer une année', 'sensible' => true],
        ];
    }

    /**
     * Matrice de permissions d'un profil (voir / agir / déléguer). Seul « Administrateur délégué » est
     * maquetté ; les autres profils renvoient null.
     *
     * @return array<string, array{voir: bool, agir: bool, deleguer: bool}>|null
     */
    public static function permissions(string $cle): ?array
    {
        if ($cle !== 'delegue') {
            return null;
        }

        $agit = ['voir' => false, 'agir' => true, 'deleguer' => false];

        return [
            'saisir_notes' => ['voir' => true, 'agir' => false, 'deleguer' => false],
            'valider_notes' => $agit,
            'verrouiller' => $agit,
            'corriger_publie' => $agit,
            'publier' => $agit,
            'valider_deliberations' => $agit,
            'gerer_eleves' => ['voir' => true, 'agir' => true, 'deleguer' => false],
            'cloturer' => $agit,
        ];
    }

    /** @return list<array{delegue: string, fonction: string, perimetre: string, duree: string}> */
    public static function delegations(): array
    {
        return [
            ['delegue' => 'Esso T.', 'fonction' => 'Censeur', 'perimetre' => 'Notes, Documents, Élèves', 'duree' => 'Jusqu’au 31 juil. 2027'],
            ['delegue' => 'Ayele K.', 'fonction' => 'Secrétaire', 'perimetre' => 'Élèves, Documents', 'duree' => 'Jusqu’au 31 juil. 2027'],
        ];
    }
}

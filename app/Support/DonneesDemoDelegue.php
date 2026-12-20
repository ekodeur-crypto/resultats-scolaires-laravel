<?php

namespace App\Support;

/**
 * DONNÉES DE MAQUETTE de l'espace de l'administrateur délégué (maquette « Administrateur délégué · Accueil »)
 * — à supprimer avec les vrais modèles (lot 1).
 *
 * Un administrateur délégué agit dans l'espace Administration avec un menu réduit à ses droits délégués ;
 * il ne publie pas les résultats et ne valide pas les délibérations, sauf droit explicite du proviseur.
 */
final class DonneesDemoDelegue
{
    /** @return array{annee: string, prenom: string, fonction: string, utilisateur: array{nom: string, initiales: string, role: string}} */
    public static function contexte(): array
    {
        return [
            'annee' => '2026-2027',
            'prenom' => 'Esso',
            'fonction' => 'Censeur',
            'utilisateur' => ['nom' => 'Esso T.', 'initiales' => 'ET', 'role' => 'Administrateur délégué'],
        ];
    }

    /** @return list<array{libelle: string, valeur: int}> */
    public static function chiffres(): array
    {
        return [
            ['libelle' => 'Élèves', 'valeur' => 222],
            ['libelle' => 'Dossiers incomplets', 'valeur' => 3],
            ['libelle' => 'Bulletins à générer', 'valeur' => 4],
        ];
    }

    /** @return list<string> */
    public static function permissions(): array
    {
        return ['Consulter les notes', 'Gérer les élèves', 'Générer les documents'];
    }
}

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
    /** @return list<array{libelle: string, valeur: int}> */
    public static function chiffres(): array
    {
        return [
            ['libelle' => 'Élèves', 'valeur' => 222],
            ['libelle' => 'Dossiers incomplets', 'valeur' => 3],
            ['libelle' => 'Bulletins à générer', 'valeur' => 4],
        ];
    }
}

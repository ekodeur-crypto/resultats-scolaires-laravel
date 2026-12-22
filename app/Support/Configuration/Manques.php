<?php

namespace App\Support\Configuration;

use App\Models\Bareme;
use App\Models\Classe;
use App\Models\Etablissement;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\ParametresCalcul;
use App\Models\ParametresNotation;

/**
 * Ce qui manque à la configuration (RB-CFG-004, RB-CAL-001). Une configuration incomplète ne doit pas produire de
 * résultats officiels : le calcul (lot 6) demandera une liste vide.
 */
final class Manques
{
    /** @return array<string, string> clé => ce qu'il reste à faire ; vide si tout est prêt */
    public static function liste(): array
    {
        return array_filter([
            'identite' => Etablissement::query()->exists() ? null : 'Indiquer le nom de l’établissement.',
            'baremes' => Bareme::query()->where('actif', true)->exists() ? null : 'Créer un barème.',
            'notation' => ParametresNotation::query()->where('est_courante', true)->whereNotNull('validee_le')->exists() ? null : 'Valider les règles de notation.',
            'calcul' => ParametresCalcul::query()->where('est_courante', true)->whereNotNull('validee_le')->exists() ? null : 'Valider les règles de calcul.',
            'niveaux' => Niveau::query()->where('actif', true)->exists() ? null : 'Créer un niveau.',
            'classes' => Classe::query()->where('actif', true)->exists() ? null : 'Créer une classe.',
            'matieres' => Matiere::query()->where('actif', true)->exists() ? null : 'Créer une matière.',
        ]);
    }
}

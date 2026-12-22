<?php

namespace App\Support;

/**
 * DONNÉES DE MAQUETTE des appréciations de l'enseignant (maquette « Appréciations ») — à supprimer avec les
 * vrais modèles (lot 5). Les moyennes sont du texte : jamais de float (règles § 4).
 */
final class DonneesDemoAppreciations
{
    public static function entete(): string
    {
        return '5e B · Mathématiques · Trimestre 1';
    }

    /** @return array<string, array{nom: string, moyenne: string, appreciation: string}> */
    public static function eleves(): array
    {
        return [
            'e1' => ['nom' => 'Agbeko Selom', 'moyenne' => '14,6', 'appreciation' => 'Bon trimestre, continuez ainsi.'],
            'e2' => ['nom' => 'Amoussou Esi', 'moyenne' => '16,2', 'appreciation' => 'Excellent travail.'],
            'e3' => ['nom' => 'Kpogo Selom', 'moyenne' => '15,4', 'appreciation' => ''],
            'e4' => ['nom' => 'Tevi Akouvi', 'moyenne' => '14,9', 'appreciation' => ''],
        ];
    }
}

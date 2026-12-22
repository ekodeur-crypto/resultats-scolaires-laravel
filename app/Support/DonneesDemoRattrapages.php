<?php

namespace App\Support;

use App\Enums\EtatRattrapage;

/**
 * DONNÉES DE MAQUETTE des rattrapages (maquette « Rattrapage ») — à supprimer avec les vrais modèles (lot 4).
 * Les notes sont du texte : le calcul réel passera par app/Calcul en décimal exact (règles § 4).
 */
final class DonneesDemoRattrapages
{
    public static function examen(): string
    {
        return 'Examen trimestriel · Trimestre 1';
    }

    /** @return list<array{eleve: string, matiere: string, motif: string, note: ?string, etat: EtatRattrapage}> */
    public static function rattrapages(): array
    {
        return [
            ['eleve' => 'Folly Edoh', 'matiere' => 'Mathématiques', 'motif' => 'Absence justifiée', 'note' => null, 'etat' => EtatRattrapage::RattrapagePrevu],
            ['eleve' => 'Quashie Ama', 'matiere' => 'Français', 'motif' => 'Absence justifiée', 'note' => '11,5', 'etat' => EtatRattrapage::NoteSaisie],
        ];
    }

    /** Règle d'examen appliquée (paramètre de l'examen, jamais une constante : règles § 1). */
    public static function regle(): string
    {
        return 'la meilleure note est retenue';
    }
}

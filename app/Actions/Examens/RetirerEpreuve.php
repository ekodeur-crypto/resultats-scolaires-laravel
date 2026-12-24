<?php

namespace App\Actions\Examens;

use App\Actions\Concerns\ConstruitExamen;
use App\Models\Epreuve;
use App\Models\Examen;
use App\Models\User;

/** Retire une épreuve ou un rattrapage de l’examen ; ses lignes restent dans l’historique (F-EXA-003, RB-EXA-008). */
final class RetirerEpreuve
{
    use ConstruitExamen;

    public function executer(User $auteur, Epreuve $epreuve, ?string $motif = null): Epreuve
    {
        return $this->modifierExamen($auteur, $epreuve->examen, 'examens.configurer_sessions', $motif, function (Examen $examen) use ($auteur, $epreuve, $motif): Epreuve {
            $ligne = Epreuve::query()->where('examen_id', $examen->id)->findOrFail($epreuve->id);

            if ($ligne->rattrapages()->where('active', true)->exists()) {
                $this->refuser('epreuve', 'Cette épreuve a un rattrapage : retirez-le d’abord.');
            }

            $this->changer($auteur, $ligne, ['active' => false], 'examens.configurer_sessions', $motif, ['active']);

            return $ligne;
        });
    }
}

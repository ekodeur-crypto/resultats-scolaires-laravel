<?php

namespace App\Actions\Examens;

use App\Actions\Concerns\ModifieExamen;
use App\Enums\StatutExamen;
use App\Models\Examen;
use App\Models\ParametresCalcul;
use App\Models\User;
use App\Support\Examens\ControleExamen;
use App\Support\Examens\Participants;

/** Valide une configuration complète et établit la liste des participants (CF-001 § 5.2, RB-EXA-003, RB-EXA-008). */
final class ValiderConfiguration
{
    use ModifieExamen;

    public function executer(User $auteur, Examen $examen): Examen
    {
        $this->exigerToutLExamen($auteur, 'examens.modifier', $examen);

        return $this->dansExamen($examen, function (Examen $actuel) use ($auteur): Examen {
            if ($actuel->configuration_validee_le !== null) {
                $this->refuser('examen', 'Cette configuration est déjà validée.');
            }

            $actuel->parametres_calcul_id ??= ParametresCalcul::query()->where('est_courante', true)->value('id');
            $manques = ControleExamen::manques($actuel);

            if ($manques !== []) {
                $this->refuser('configuration', implode(' ', $manques));
            }

            $avant = $actuel->statut;
            $this->enregistrer($auteur, $actuel, [
                'statut' => $avant === StatutExamen::Ouvert ? $avant : StatutExamen::Valide,
                'configuration_validee_le' => now(),
                'configuration_validee_par_id' => $auteur->id,
            ], 'examens.valider_configuration');

            $bilan = Participants::synchroniser($actuel);
            $this->tracer($auteur, $actuel, 'examens.valider_configuration', $avant, changements: $bilan);

            return $actuel;
        });
    }
}

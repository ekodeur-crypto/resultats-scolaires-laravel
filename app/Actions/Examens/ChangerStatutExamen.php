<?php

namespace App\Actions\Examens;

use App\Actions\Concerns\ModifieExamen;
use App\Enums\StatutExamen;
use App\Enums\StatutParticipation;
use App\Models\Examen;
use App\Models\User;
use App\Support\Examens\ControleExamen;
use App\Support\Examens\Participants;

/** Ouvre, clôture ou annule un examen (MP-001 § 3.7, RB-EXA-003). Clos ou annulé, il ne se rouvre pas. */
final class ChangerStatutExamen
{
    use ModifieExamen;

    public function executer(User $auteur, Examen $examen, StatutExamen $statut, ?string $motif = null): Examen
    {
        $this->exigerToutLExamen($auteur, $statut === StatutExamen::Clos ? 'examens.cloturer' : 'examens.modifier', $examen);

        return $this->dansExamen($examen, function (Examen $actuel) use ($auteur, $statut, $motif): Examen {
            $avant = $actuel->statut;
            $operation = match ([$avant, $statut]) {
                [StatutExamen::Valide, StatutExamen::Ouvert] => 'examens.ouvrir',
                [StatutExamen::Ouvert, StatutExamen::Clos] => 'examens.cloturer',
                [StatutExamen::Brouillon, StatutExamen::Annule], [StatutExamen::Valide, StatutExamen::Annule] => 'examens.annuler',
                default => $this->refuser('statut', "Un examen « {$avant->libelle()} » ne peut pas devenir « {$statut->libelle()} »."),
            };

            if ($statut === StatutExamen::Annule && blank($motif)) {
                $this->refuser('motif', 'Indiquez le motif.');
            }

            $bilan = null;

            if ($statut === StatutExamen::Ouvert) {
                $this->exigerRien(ControleExamen::manques($actuel));
                // Les inscriptions ont pu bouger depuis la validation.
                $bilan = Participants::synchroniser($actuel);

                if (! $actuel->participations()->where('statut', StatutParticipation::Active)->exists()) {
                    $this->refuser('participants', 'Aucun élève n’est concerné par cet examen.');
                }

                Participants::preparerPresences($actuel);
            }

            if ($statut === StatutExamen::Clos) {
                $this->exigerRien(ControleExamen::blocages($actuel));
            }

            $this->enregistrer($auteur, $actuel, ['statut' => $statut], $operation, $motif);
            $this->tracer($auteur, $actuel, $operation, $avant, $motif, $bilan);

            return $actuel;
        });
    }

    /** @param  list<string>  $problemes */
    private function exigerRien(array $problemes): void
    {
        if ($problemes !== []) {
            $this->refuser('configuration', implode(' ', $problemes));
        }
    }
}

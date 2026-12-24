<?php

namespace App\Actions\Resultats;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Enums\EtatResultat;
use App\Enums\StatutCalcul;
use App\Models\Calcul;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Resultats\ControleCalcul;
use App\Support\Resultats\SourceCalcul;

/** Rend un calcul officiel. La version officielle précédente reste, marquée remplacée (RB-CAL-012, RB-NOT-013). */
final class ValiderResultats
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @param  ?string  $motif  obligatoire si des élèves n'ont pas de moyenne à cause d'une donnée manquante */
    public function executer(User $auteur, Calcul $calcul, ?string $motif = null): Calcul
    {
        Autorisation::exiger($auteur, 'resultats.valider', $calcul);

        return $this->dansAnnee($calcul->annee_scolaire_id, function () use ($auteur, $calcul, $motif): Calcul {
            $actuel = Calcul::query()->lockForUpdate()->findOrFail($calcul->id);

            if ($actuel->statut !== StatutCalcul::Provisoire) {
                $this->refuser('calcul', 'Ce calcul est déjà validé ou remplacé.');
            }

            $restants = ControleCalcul::examensNonClos($actuel);

            if ($restants !== []) {
                $this->refuser('examens', implode(' ', $restants));
            }

            if (ControleCalcul::perime($actuel)) {
                $this->refuser('calcul', 'Des notes ou des règles ont changé depuis ce calcul : refaites-le.');
            }

            $bloques = $actuel->resultats()->where('etat', EtatResultat::Bloque)->count();

            if ($bloques > 0 && blank($motif)) {
                $this->refuser('motif', "Élèves sans moyenne à cause d’une donnée manquante : {$bloques}. Indiquez pourquoi vous validez quand même.");
            }

            $officiel = SourceCalcul::duCalcul($actuel)->officiel($actuel->classeAnnuelle);

            if ($officiel !== null) {
                $this->enregistrer($auteur, $officiel, ['statut' => StatutCalcul::Remplace], 'resultats.valider', $actuel->motif);
            }

            $this->enregistrer($auteur, $actuel, [
                'statut' => StatutCalcul::Valide, 'valide_par_id' => $auteur->id, 'valide_le' => now(), 'motif_validation' => $motif,
            ], 'resultats.valider', $motif);

            return $actuel;
        });
    }
}

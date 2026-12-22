<?php

namespace App\Actions\AnneesScolaires;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Enums\TypePeriode;
use App\Models\AnneeScolaire;
use App\Models\Periode;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/** Fixe les dates des trois trimestres, les mêmes pour tous les niveaux (MCD H6, Q4). */
final class DefinirTrimestres
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @param  list<array{date_debut: string, date_fin: string}>  $trimestres  les trois, dans l'ordre */
    public function executer(User $auteur, AnneeScolaire $annee, array $trimestres): void
    {
        Autorisation::exigerPartout($auteur, 'annees.preparer');

        $this->dansAnnee($annee->id, function (AnneeScolaire $annee) use ($auteur, $trimestres): void {
            $valides = Validator::make(['trimestres' => $trimestres], [
                'trimestres' => ['required', 'list', 'size:3'],
                'trimestres.*.date_debut' => ['required', 'date_format:Y-m-d'],
                'trimestres.*.date_fin' => ['required', 'date_format:Y-m-d', 'after:trimestres.*.date_debut'],
            ], ['trimestres.size' => 'Indiquez les trois trimestres.'])->validate()['trimestres'];

            foreach ($valides as $rang => ['date_debut' => $debut, 'date_fin' => $fin]) {
                if ($debut < $annee->date_debut->toDateString() || $fin > $annee->date_fin->toDateString()) {
                    $this->refuser("trimestres.{$rang}.date_debut", 'Ce trimestre sort des dates de l’année.');
                }

                if ($rang > 0 && $debut <= $valides[$rang - 1]['date_fin']) {
                    $this->refuser("trimestres.{$rang}.date_debut", 'Ce trimestre commence avant la fin du précédent.');
                }
            }

            foreach ($valides as $rang => $dates) {
                $cle = ['annee_scolaire_id' => $annee->id, 'type' => TypePeriode::Trimestre, 'numero' => $rang + 1];
                $periode = Periode::query()->where($cle)->first() ?? new Periode($cle + ['libelle' => 'Trimestre '.($rang + 1)]);
                $this->enregistrer($auteur, $periode, ['date_debut' => $dates['date_debut'], 'date_fin' => $dates['date_fin']], 'annees.preparer');
            }
        });
    }
}

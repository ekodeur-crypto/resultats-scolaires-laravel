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

/** Fixe les dates des trois trimestres ou des deux semestres, les mêmes pour tous les niveaux (MCD H6, Q4, décision 0017). */
final class DefinirPeriodes
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @param  list<array{date_debut: string, date_fin: string}>  $periodes  toutes, dans l'ordre */
    public function executer(User $auteur, AnneeScolaire $annee, array $periodes, TypePeriode $type = TypePeriode::Trimestre): void
    {
        Autorisation::exigerPartout($auteur, 'annees.preparer');

        $this->dansAnnee($annee->id, function (AnneeScolaire $annee) use ($auteur, $periodes, $type): void {
            if ($annee->periodes()->where('type', '!=', $type)->exists()) {
                $this->refuser('type', 'Cette année est déjà découpée autrement : ses périodes ne changent plus de type.');
            }

            $valides = Validator::make(['periodes' => $periodes], [
                'periodes' => ['required', 'list', 'size:'.$type->nombre()],
                'periodes.*.date_debut' => ['required', 'date_format:Y-m-d'],
                'periodes.*.date_fin' => ['required', 'date_format:Y-m-d', 'after:periodes.*.date_debut'],
            ], ['periodes.size' => "Indiquez les {$type->nombre()} {$type->value}s."])->validate()['periodes'];

            foreach ($valides as $rang => ['date_debut' => $debut, 'date_fin' => $fin]) {
                if ($debut < $annee->date_debut->toDateString() || $fin > $annee->date_fin->toDateString()) {
                    $this->refuser("periodes.{$rang}.date_debut", 'Cette période sort des dates de l’année.');
                }

                if ($rang > 0 && $debut <= $valides[$rang - 1]['date_fin']) {
                    $this->refuser("periodes.{$rang}.date_debut", 'Cette période commence avant la fin de la précédente.');
                }
            }

            foreach ($valides as $rang => $dates) {
                $cle = ['annee_scolaire_id' => $annee->id, 'type' => $type, 'numero' => $rang + 1];
                $periode = Periode::query()->where($cle)->first() ?? new Periode($cle + ['libelle' => $type->libelle().' '.($rang + 1)]);
                $this->enregistrer($auteur, $periode, ['date_debut' => $dates['date_debut'], 'date_fin' => $dates['date_fin']], 'annees.preparer');
            }
        });
    }
}

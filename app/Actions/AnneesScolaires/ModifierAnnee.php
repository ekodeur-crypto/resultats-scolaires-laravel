<?php

namespace App\Actions\AnneesScolaires;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Enums\StatutAnnee;
use App\Models\AnneeScolaire;
use App\Models\Coefficient;
use App\Models\User;
use App\Rules\NonPris;
use App\Support\Autorisation\Autorisation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;

/** Corrige l'intitulé et les dates d'une année (F-ANN-001). Le début ne bouge plus une fois l'année active. */
final class ModifierAnnee
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @param  array{intitule: string, date_debut: string, date_fin: string}  $donnees  dates en AAAA-MM-JJ */
    public function executer(User $auteur, AnneeScolaire $annee, array $donnees): AnneeScolaire
    {
        Autorisation::exigerPartout($auteur, 'annees.preparer');

        return $this->dansAnnee($annee->id, function (AnneeScolaire $annee) use ($auteur, $donnees): AnneeScolaire {
            $valides = Validator::make($donnees, [
                'intitule' => ['required', 'string', 'max:20', new NonPris($annee, 'intitule')],
                'date_debut' => ['required', 'date_format:Y-m-d'],
                'date_fin' => ['required', 'date_format:Y-m-d', 'after:date_debut'],
            ], attributes: ['intitule' => 'intitulé'])->validate();

            ['date_debut' => $debut, 'date_fin' => $fin] = $valides;
            $ancienDebut = $annee->date_debut->toDateString();

            if ($debut !== $ancienDebut && $annee->statut !== StatutAnnee::EnPreparation) {
                $this->refuser('date_debut', 'Le début d’une année active ne change plus.');
            }

            if ($annee->periodes()->where(fn (Builder $q) => $q->whereDate('date_debut', '<', $debut)->orWhereDate('date_fin', '>', $fin))->exists()) {
                $this->refuser('date_fin', 'Les trimestres doivent rester dans l’année : modifiez-les d’abord.');
            }

            $coefficients = fn (): Builder => Coefficient::query()
                ->whereHas('matiereEnseignee', fn (Builder $q) => $q->where('annee_scolaire_id', $annee->id));

            // Les coefficients de départ suivent le début de l'année ; les suivants doivent rester dans l'année.
            if ($coefficients()->whereDate('applicable_du', '!=', $ancienDebut)
                ->where(fn (Builder $q) => $q->whereDate('applicable_du', '<=', $debut)->orWhereDate('applicable_du', '>', $fin))->exists()) {
                $this->refuser('date_debut', 'Un changement de coefficient tombe hors de ces dates.');
            }

            if ($debut !== $ancienDebut) {
                $coefficients()->whereDate('applicable_du', $ancienDebut)->get()
                    ->each(fn (Coefficient $coefficient) => $coefficient->update(['applicable_du' => $debut]));
            }

            $this->enregistrer($auteur, $annee, $valides, 'annees.preparer');

            return $annee;
        });
    }
}

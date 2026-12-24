<?php

namespace App\Actions\AnneesScolaires;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Enums\StatutAnnee;
use App\Models\AnneeScolaire;
use App\Models\User;
use App\Rules\NonPris;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/** Crée une année scolaire, en préparation (F-ANN-001, RB-ANN-001, REC-003). */
final class CreerAnnee
{
    use EnregistreAvecAudit;

    /** @param  array{intitule: string, date_debut: string, date_fin: string}  $donnees  dates en AAAA-MM-JJ */
    public function executer(User $auteur, array $donnees): AnneeScolaire
    {
        Autorisation::exigerPartout($auteur, 'annees.creer');
        $annee = new AnneeScolaire;

        $valides = Validator::make($donnees, [
            'intitule' => ['required', 'string', 'max:20', new NonPris($annee, 'intitule')],
            'date_debut' => ['required', 'date_format:Y-m-d'],
            'date_fin' => ['required', 'date_format:Y-m-d', 'after:date_debut'],
        ], attributes: ['intitule' => 'intitulé'])->validate();

        $this->enregistrer($auteur, $annee, [...$valides, 'statut' => StatutAnnee::EnPreparation, 'est_courante' => false], 'annees.creer');

        return $annee;
    }
}

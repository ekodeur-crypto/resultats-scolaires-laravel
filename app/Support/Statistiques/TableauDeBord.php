<?php

namespace App\Support\Statistiques;

use App\Enums\EtatSaisie;
use App\Enums\StatutCalcul;
use App\Enums\StatutClasse;
use App\Enums\StatutExamen;
use App\Enums\StatutInscription;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Calcul;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Database\Eloquent\Builder;

/** Indicateurs de l'année courante pour la direction (F-STA-001, RB-STA-002). */
final class TableauDeBord
{
    /** @return ?array<string, int|string> null : aucune année courante */
    public static function lire(User $lecteur): ?array
    {
        Autorisation::exigerPartout($lecteur, 'statistiques.consulter_tableau_bord');
        $annee = AnneeScolaire::courante();

        if ($annee === null) {
            return null;
        }

        $ouverts = Examen::query()->where(['annee_scolaire_id' => $annee->id, 'statut' => StatutExamen::Ouvert]);
        $feuilles = fn (EtatSaisie $etat): int => EpreuveClasse::query()->where(['active' => true, 'statut_saisie' => $etat])
            ->whereIn('examen_id', (clone $ouverts)->select('id'))->whereHas('epreuve', fn (Builder $q) => $q->where('active', true))->count();

        return [
            'annee' => $annee->intitule,
            'eleves' => $annee->inscriptions()->where('statut', StatutInscription::Validee)->count(),
            'classes' => $annee->classesAnnuelles()->where('statut', StatutClasse::Ouverte)->count(),
            'enseignants' => Affectation::query()->actives()->where('annee_scolaire_id', $annee->id)->distinct()->count('enseignant_id'),
            'examens_ouverts' => $ouverts->count(),
            'saisies_incompletes' => $feuilles(EtatSaisie::EnSaisie),
            'notes_a_valider' => $feuilles(EtatSaisie::Soumise),
            'resultats_a_valider' => Calcul::query()->where(['annee_scolaire_id' => $annee->id, 'statut' => StatutCalcul::Provisoire])->count(),
        ];
    }
}

<?php

namespace App\Support\Examens;

use App\Enums\EtatSaisie;
use App\Enums\StatutExamen;
use App\Enums\StatutParticipation;
use App\Models\Epreuve;
use App\Models\Examen;
use App\Models\ExamenMatiere;
use App\Models\ParticipationEpreuve;
use App\Support\Notes\ControleNotes;
use Illuminate\Database\Eloquent\Builder;

/** Ce qui empêche de valider ou de clôturer un examen (RB-EXA-003, RB-EXA-008). */
final class ControleExamen
{
    /** @return list<string> ce qui manque avant de valider la configuration ; vide : elle est complète */
    public static function manques(Examen $examen): array
    {
        $manques = [];
        $periode = $examen->periode;
        [$debut, $fin] = [$examen->date_debut->toDateString(), $examen->date_fin->toDateString()];

        if ($debut < $periode->date_debut->toDateString() || $fin > $periode->date_fin->toDateString()) {
            $manques[] = "Les dates de l’examen sortent de la période « {$periode->libelle} ».";
        }

        if ($examen->parametres_calcul_id === null) {
            $manques[] = 'Les règles de calcul de l’établissement ne sont pas définies.';
        }

        $classes = $examen->classes()->where('active', true)->with('classeAnnuelle')->get();
        $matieres = $examen->matieres()->where('active', true)->with('matiere')->get()->groupBy('classe_annuelle_id');
        $epreuves = $examen->epreuves()->where('active', true)->whereNull('epreuve_initiale_id')
            ->with(['classes' => fn ($q) => $q->where('active', true)])->get();

        if ($classes->isEmpty()) {
            $manques[] = 'Aucune classe n’est choisie.';
        }

        foreach ($classes as $classe) {
            $libelle = $classe->classeAnnuelle->libelle;
            $siennes = $matieres[$classe->classe_annuelle_id] ?? collect();

            if ($siennes->isEmpty()) {
                $manques[] = "{$libelle} : aucune matière.";
            }

            foreach ($siennes as $matiere) {
                array_push($manques, ...self::manquesMatiere($matiere, $epreuves->all(), $libelle));
            }
        }

        foreach ($epreuves as $epreuve) {
            $jour = $epreuve->date?->toDateString();

            $manques[] = match (true) {
                $epreuve->classes->isEmpty() => "Épreuve « {$epreuve->libelle} » : aucune classe.",
                $jour === null => "Épreuve « {$epreuve->libelle} » : aucune date.",
                $jour < $debut || $jour > $fin => "Épreuve « {$epreuve->libelle} » : sa date sort de l’examen.",
                default => null,
            };
        }

        return array_values(array_filter($manques));
    }

    /** @return list<string> ce qui empêche de clôturer */
    public static function blocages(Examen $examen): array
    {
        $blocages = [];

        if ($examen->statut === StatutExamen::Ouvert && $examen->configuration_validee_le === null) {
            $blocages[] = 'La configuration a changé : validez-la de nouveau.';
        }

        $vides = ParticipationEpreuve::query()->where('examen_id', $examen->id)->whereNull('statut')
            ->whereHas('participation', fn (Builder $q) => $q->where('statut', StatutParticipation::Active))
            ->whereHas('epreuveClasse', fn (Builder $q) => $q->where('active', true)->whereHas('epreuve', fn (Builder $e) => $e->where('active', true)))
            ->count();

        if ($vides > 0) {
            $blocages[] = "Présences à relever : {$vides}.";
        }

        $ouvertes = ControleNotes::feuilles($examen)->where('statut_saisie', '!=', EtatSaisie::Verrouillee)
            ->whereHas('presences', fn (Builder $q) => ControleNotes::attendues($q))->count();

        if ($ouvertes > 0) {
            $blocages[] = "Feuilles de notes à verrouiller : {$ouvertes}.";
        }

        return $blocages;
    }

    /**
     * @param  list<Epreuve>  $epreuves
     * @return list<string>
     */
    private static function manquesMatiere(ExamenMatiere $matiere, array $epreuves, string $classe): array
    {
        $manques = [];

        if ($matiere->coefficient === null) {
            $manques[] = "{$classe}, {$matiere->matiere->libelle} : aucun coefficient.";
        }

        if (! array_any($epreuves, fn (Epreuve $e): bool => $e->matiere_id === $matiere->matiere_id
            && $e->classes->contains('classe_annuelle_id', $matiere->classe_annuelle_id))) {
            $manques[] = "{$classe}, {$matiere->matiere->libelle} : aucune épreuve.";
        }

        return $manques;
    }
}

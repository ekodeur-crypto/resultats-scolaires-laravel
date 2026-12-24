<?php

namespace Tests\Concerns;

use App\Actions\Examens\ChangerStatutExamen;
use App\Actions\Resultats\CalculerResultats;
use App\Actions\Resultats\ValiderResultats;
use App\Enums\EtatSaisie;
use App\Enums\StatutExamen;
use App\Models\AnneeScolaire;
use App\Models\Calcul;
use App\Models\ClasseAnnuelle;
use App\Models\Epreuve;
use App\Models\Examen;
use App\Models\Inscription;
use App\Models\ParametresCalcul;
use App\Models\ParametresNotation;
use App\Models\Periode;
use App\Models\Resultat;
use App\Support\Notes\ControleNotes;

/** Règles de l'école (décision 0012) : absence injustifiée et non évalué comptent zéro, arrondi à trois décimales. */
trait CalculeDesResultats
{
    use PrepareUnExamen;

    private function preparerCalculs(): void
    {
        $this->preparerEcole();
        // Sans passer par le modèle, qui refuse de changer une version validée.
        ParametresNotation::query()->toBase()->update(['regle_absence_injustifiee' => 'compter_zero', 'regle_non_evalue' => 'compter_zero']);
        ParametresCalcul::query()->toBase()->update(['nombre_decimales' => 3]);
    }

    /** @param  array<string, mixed>  $options */
    private function reglages(array $options): ParametresCalcul
    {
        ParametresCalcul::query()->where('est_courante', true)->update(['est_courante' => false]);

        return ParametresCalcul::factory()->validee()->create(['est_courante' => true, 'nombre_decimales' => 3, ...$options]);
    }

    /** Une valeur est une note, ou un statut de présence. */
    private function remplir(Epreuve $epreuve, Inscription $eleve, string $valeur): void
    {
        is_numeric($valeur) ? $this->noter($epreuve, $eleve, $valeur) : $this->relever($epreuve, $eleve, $valeur, 'Justificatif');
    }

    private function clore(Examen $examen, ?string $motif = null): void
    {
        foreach (ControleNotes::feuilles($examen)->whereHas('presences')->where('statut_saisie', '!=', EtatSaisie::Verrouillee)->get() as $feuille) {
            $this->verrouiller($feuille, $motif);
        }

        $this->fait(ChangerStatutExamen::class, $examen, StatutExamen::Clos);
    }

    /**
     * Examen clos de la classe A, avec les notes de Maths (coef. 4) et de Français (coef. 3) de chaque élève.
     *
     * @param  list<array{Inscription, string, string}>  $notes
     * @param  array<string, mixed>  $donnees
     */
    private function examenClos(array $notes, array $donnees = []): Examen
    {
        [$examen, $maths, $francais] = $this->ouvert(['classes' => [$this->classeA->id], ...$donnees]);

        foreach ($notes as [$eleve, $enMaths, $enFrancais]) {
            $this->remplir($maths, $eleve, $enMaths);
            $this->remplir($francais, $eleve, $enFrancais);
        }

        $this->clore($examen);

        return $examen->fresh();
    }

    private function calculer(Examen|Periode|AnneeScolaire $source, ?ClasseAnnuelle $classe = null, ?string $motif = null): Calcul
    {
        return $this->fait(CalculerResultats::class, $source, $classe ?? $this->classeA, $motif);
    }

    private function officialiser(Examen|Periode|AnneeScolaire $source, ?ClasseAnnuelle $classe = null, ?string $motif = null): Calcul
    {
        return $this->fait(ValiderResultats::class, $this->calculer($source, $classe, $motif));
    }

    private function resultat(Calcul $calcul, ?Inscription $eleve = null): Resultat
    {
        return $calcul->resultats()->where('inscription_id', ($eleve ?? $this->ama)->id)->sole();
    }
}

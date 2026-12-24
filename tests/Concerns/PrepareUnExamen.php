<?php

namespace Tests\Concerns;

use App\Actions\Examens\ChangerStatutExamen;
use App\Actions\Examens\CreerExamen;
use App\Actions\Examens\EnregistrerEpreuve;
use App\Actions\Examens\EnregistrerPresences;
use App\Actions\Examens\ValiderConfiguration;
use App\Actions\Notes\ChangerEtatFeuille;
use App\Actions\Notes\SaisirNotes;
use App\Enums\EtatSaisie;
use App\Enums\StatutExamen;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Bareme;
use App\Models\ClasseAnnuelle;
use App\Models\Coefficient;
use App\Models\Enseignant;
use App\Models\Epreuve;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\MatiereEnseignee;
use App\Models\ParametresCalcul;
use App\Models\ParametresNotation;
use App\Models\ParticipationEpreuve;
use App\Models\Periode;
use App\Models\TypeExamen;
use App\Models\User;

/** Une année, deux classes du même niveau, Maths (coef. 4) et Français (coef. 3), un élève par classe, règles en vigueur. */
trait PrepareUnExamen
{
    use ExecuteActions;

    private AnneeScolaire $annee;

    private Periode $periode;

    private ClasseAnnuelle $classeA;

    private ClasseAnnuelle $classeB;

    private Matiere $maths;

    private Matiere $francais;

    private Bareme $sur20;

    private TypeExamen $type;

    private Inscription $ama;

    private Inscription $yao;

    private function preparerEcole(): void
    {
        $this->travelTo('2026-12-10 10:00:00');
        $this->proviseur = $this->connecter('proviseur');
        $this->annee = AnneeScolaire::factory()->courante()->create(['intitule' => '2026-2027']);
        $this->periode = Periode::factory()->create(['annee_scolaire_id' => $this->annee->id]);
        ParametresNotation::factory()->validee()->create(['est_courante' => true]);
        ParametresCalcul::factory()->validee()->create(['est_courante' => true]);
        $this->sur20 = Bareme::factory()->create(['note_minimale' => '0', 'note_maximale' => '20']);
        $this->type = TypeExamen::factory()->create(['code' => 'COMPO']);

        $this->classeA = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $this->annee->id, 'libelle' => '6e A']);
        $this->classeB = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $this->annee->id, 'niveau_id' => $this->classeA->niveau_id, 'libelle' => '6e B']);
        $this->maths = $this->enseigner('4', 'Maths');
        $this->francais = $this->enseigner('3', 'Français');
        $this->ama = $this->inscrire($this->classeA);
        $this->yao = $this->inscrire($this->classeB);
    }

    private function enseigner(?string $coefficient, string $libelle): Matiere
    {
        $enseignee = MatiereEnseignee::factory()->create(['matiere_id' => Matiere::factory()->create(['libelle' => $libelle])->id, 'annee_scolaire_id' => $this->annee->id, 'niveau_id' => $this->classeA->niveau_id, 'bareme_id' => $this->sur20->id]);

        if ($coefficient !== null) {
            Coefficient::factory()->create(['matiere_enseignee_id' => $enseignee->id, 'valeur' => $coefficient, 'applicable_du' => '2026-09-01']);
        }

        return $enseignee->matiere;
    }

    private function inscrire(ClasseAnnuelle $classe): Inscription
    {
        return Inscription::factory()->validee()->create(['classe_annuelle_id' => $classe->id, 'date_effet' => '2026-09-01']);
    }

    /** @param  array<string, mixed>  $donnees */
    private function creer(array $donnees = []): Examen
    {
        return $this->fait(CreerExamen::class, $this->periode, $this->type, [
            'intitule' => 'Composition', 'date_debut' => '2026-12-01', 'date_fin' => '2026-12-12',
            'classes' => [$this->classeA->id, $this->classeB->id], ...$donnees,
        ]);
    }

    /** @param  array<string, mixed>  $donnees */
    private function epreuve(Examen $examen, Matiere $matiere, array $donnees = []): Epreuve
    {
        return $this->fait(EnregistrerEpreuve::class, $examen, ['matiere_id' => $matiere->id, 'date' => '2026-12-01', ...$donnees]);
    }

    /**
     * Examen ouvert avec une épreuve par matière.
     *
     * @param  array<string, mixed>  $donnees
     * @return array{Examen, Epreuve, Epreuve}
     */
    private function ouvert(array $donnees = []): array
    {
        $examen = $this->creer($donnees);
        $epreuves = [$this->epreuve($examen, $this->maths), $this->epreuve($examen, $this->francais, ['date' => '2026-12-02'])];
        $this->fait(ValiderConfiguration::class, $examen);

        return [$this->fait(ChangerStatutExamen::class, $examen, StatutExamen::Ouvert), ...$epreuves];
    }

    private function relever(Epreuve $epreuve, Inscription $inscription, string $statut, ?string $justification = null): void
    {
        $this->fait(EnregistrerPresences::class, $epreuve, [$this->participation($epreuve->examen, $inscription) => ['statut' => $statut, 'justification' => $justification]]);
    }

    private function feuille(Epreuve $epreuve, ?ClasseAnnuelle $classe = null): EpreuveClasse
    {
        return $epreuve->classes()->where('classe_annuelle_id', ($classe ?? $this->classeA)->id)->sole();
    }

    private function presence(Epreuve $epreuve, Inscription $inscription): ParticipationEpreuve
    {
        return ParticipationEpreuve::query()->whereRelation('epreuveClasse', 'epreuve_id', $epreuve->id)
            ->whereRelation('participation', 'inscription_id', $inscription->id)->sole();
    }

    private function noter(Epreuve $epreuve, Inscription $inscription, ?string $valeur, ?User $auteur = null): void
    {
        $presence = $this->presence($epreuve, $inscription);
        app(SaisirNotes::class)->executer($auteur ?? $this->proviseur, $presence->epreuveClasse, [$presence->participation_id => $valeur]);
    }

    private function passer(EpreuveClasse $feuille, string $etat, ?string $motif = null, ?User $auteur = null): EpreuveClasse
    {
        return app(ChangerEtatFeuille::class)->executer($auteur ?? $this->proviseur, $feuille, EtatSaisie::from($etat), $motif);
    }

    private function verrouiller(EpreuveClasse $feuille, ?string $motif = null): void
    {
        $this->passer($feuille, 'soumise');
        $this->passer($feuille, 'validee', $motif);
        $this->passer($feuille, 'verrouillee');
    }

    private function enseignantDe(ClasseAnnuelle $classe, Matiere $matiere): User
    {
        $compte = User::factory()->create()->assignRole('enseignant');
        Affectation::factory()->create(['enseignant_id' => Enseignant::factory()->create(['user_id' => $compte->id])->id, 'classe_annuelle_id' => $classe->id, 'matiere_id' => $matiere->id]);

        return $compte->fresh();
    }

    private function participation(Examen $examen, Inscription $inscription): int
    {
        return $examen->participations()->where('inscription_id', $inscription->id)->sole()->id;
    }
}

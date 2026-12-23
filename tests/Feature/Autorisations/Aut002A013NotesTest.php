<?php

namespace Tests\Feature\Autorisations;

use App\Actions\Enseignants\TerminerAffectation;
use App\Actions\Notes\ChangerEtatFeuille;
use App\Actions\Notes\SaisirNotes;
use App\Enums\EtatSaisie;
use App\Models\Affectation;
use App\Models\Note;
use App\Support\Autorisation\Cible;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PrepareUnExamen;
use Tests\TestCase;

/** Droits sur les notes (MP-001 § 3.8, SEC-002, SEC-003, SEC-004). */
class Aut002A013NotesTest extends TestCase
{
    use PrepareUnExamen, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerEcole();
    }

    /** AUT-002, RB-NOT-007 : sa matière, dans sa classe, et rien d'autre. */
    public function test_aut_002_un_enseignant_saisit_dans_sa_matiere_affectee(): void
    {
        [$examen, $maths, $francais] = $this->ouvert();
        $enseignant = $this->enseignantDe($this->classeA, $this->maths);
        $this->noter($maths, $this->ama, '12', $enseignant);
        $this->assertSame($enseignant->id, Note::sole()->auteur_id);

        $ama = $this->participation($examen, $this->ama);
        $this->interdit($enseignant, SaisirNotes::class, $this->feuille($francais), [$ama => '12']);
        $this->interdit($enseignant, SaisirNotes::class, $this->feuille($maths, $this->classeB), [$this->participation($examen, $this->yao) => '12']);

        $this->passer($this->feuille($maths), 'soumise', null, $enseignant);
        $this->interdit($enseignant, ChangerEtatFeuille::class, $this->feuille($maths), EtatSaisie::Validee);
        $this->interdit($enseignant, ChangerEtatFeuille::class, $this->feuille($francais), EtatSaisie::Soumise);
    }

    /** AUT-007 : consulter ne permet ni de saisir ni de modifier ; saisir ne permet pas de modifier. */
    public function test_aut_007_un_secretaire_ne_modifie_pas_une_note_sans_permission(): void
    {
        [$examen, $maths] = $this->ouvert();
        $this->noter($maths, $this->ama, '12');
        $ama = $this->participation($examen, $this->ama);

        foreach (['notes.consulter', 'notes.saisir'] as $droit) {
            $this->interdit($this->delegue(Cible::etablissement(), $droit), SaisirNotes::class, $this->feuille($maths), [$ama => '15']);
        }

        $this->assertSame('12.00', Note::sole()->valeur);
    }

    /** AUT-008. */
    public function test_aut_008_un_censeur_delegue_valide_dans_son_perimetre(): void
    {
        [, $maths] = $this->ouvert();
        $censeur = $this->delegue(Cible::sur($this->classeA), 'notes.valider');

        foreach ([$this->ama, $this->yao] as $eleve) {
            $this->noter($maths, $eleve, '12');
            $this->passer($this->presence($maths, $eleve)->epreuveClasse, 'soumise');
        }

        $this->assertSame(EtatSaisie::Validee, $this->passer($this->feuille($maths), 'validee', null, $censeur)->statut_saisie);
        $this->interdit($censeur, ChangerEtatFeuille::class, $this->feuille($maths, $this->classeB), EtatSaisie::Validee);
    }

    /** AUT-013, RB-ENS-005, RB-ENS-006 : l'accès s'arrête, les notes gardent leur auteur. */
    public function test_aut_013_une_affectation_terminee_ne_permet_plus_de_saisir(): void
    {
        [$examen, $maths] = $this->ouvert();
        $enseignant = $this->enseignantDe($this->classeA, $this->maths);
        $this->noter($maths, $this->ama, '12', $enseignant);
        $this->fait(TerminerAffectation::class, Affectation::query()->sole(), '2026-12-10');
        $this->noter($maths, $this->ama, '13', $enseignant->fresh());

        $this->travelTo('2026-12-11 08:00:00');
        $this->interdit($enseignant, SaisirNotes::class, $this->feuille($maths), [$this->participation($examen, $this->ama) => '14']);
        $this->assertSame(['13.00', $enseignant->id], [Note::sole()->valeur, Note::sole()->auteur_id]);
    }
}

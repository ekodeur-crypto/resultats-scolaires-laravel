<?php

namespace Tests\Feature\Recette;

use App\Actions\Examens\ModifierExamen;
use App\Actions\Examens\ValiderConfiguration;
use App\Actions\Notes\SaisirNotes;
use App\Enums\StatutNote;
use App\Enums\TypeAnomalie;
use App\Models\Epreuve;
use App\Models\Note;
use App\Support\Notes\ControleNotes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\PrepareUnExamen;
use Tests\TestCase;

class Rec012A014SaisieNotesTest extends TestCase
{
    use PrepareUnExamen, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerEcole();
    }

    /** REC-012, F-NOT-002 : barème, format et pas. */
    #[DataProvider('valeurs')]
    public function test_une_valeur_est_controlee(string $saisie, ?string $attendue): void
    {
        [, $maths] = $this->ouvert();
        $maths->update(['note_minimale' => '0', 'note_maximale' => '40', 'pas' => '0.25']);

        if ($attendue === null) {
            $this->erreurSur("notes.{$this->presence($maths, $this->ama)->participation_id}", fn () => $this->noter($maths, $this->ama, $saisie));
            $this->assertSame([0, null], [Note::count(), $this->presence($maths, $this->ama)->statut]);

            return;
        }

        $this->noter($maths, $this->ama, $saisie);
        // Gardée dans son barème, sans conversion (RB-NOT-002).
        $this->assertSame($attendue, Note::sole()->valeur);
    }

    /** @return array<string, array{string, ?string}> */
    public static function valeurs(): array
    {
        return [
            'zéro écrit' => ['0', '0.00'], 'maximum' => ['40', '40.00'], 'virgule' => ['35,5', '35.50'], 'point' => ['12.25', '12.25'],
            'trop' => ['40,25', null], 'négative' => ['-1', null], 'lettres' => ['abc', null], 'trois décimales' => ['12,125', null],
            'hors pas' => ['12,3', null], 'exposant' => ['1e1', null],
        ];
    }

    public function test_une_note_hors_bareme_se_signale_si_l_examen_le_demande(): void
    {
        [$examen, $maths] = $this->ouvert();
        $this->fait(ModifierExamen::class, $examen, ['note_hors_bareme' => 'signaler'], 'Bonus');
        $this->fait(ValiderConfiguration::class, $examen);
        $this->noter($maths, $this->ama, '21');

        $this->assertTrue(Note::sole()->hors_bareme);
        $this->assertSame([TypeAnomalie::HorsBareme], $this->anomalies($maths));
        $this->noter($maths, $this->ama, '19');
        $this->assertFalse(Note::sole()->hors_bareme);
    }

    /** Tout ou rien : une erreur n'enregistre aucune note de la liste. */
    public function test_une_erreur_n_enregistre_rien(): void
    {
        $this->inscrire($this->classeA);
        [$examen, $maths] = $this->ouvert();
        [$premier, $second] = $examen->participations()->where('classe_annuelle_id', $this->classeA->id)->pluck('id')->all();

        $this->erreurSur("notes.{$second}", fn () => $this->fait(SaisirNotes::class, $this->feuille($maths), [$premier => '12', $second => '99']));
        $this->assertSame(0, Note::count());
        $this->erreurSur('notes', fn () => $this->fait(SaisirNotes::class, $this->feuille($maths), [$this->participation($examen, $this->yao) => '12']));
    }

    /** REC-013, F-NOT-003, RB-NOT-004 : identifiée avec l'élève, la classe, la matière, l'examen et l'épreuve ; jamais zéro. */
    public function test_une_note_manquante_est_une_anomalie(): void
    {
        [$examen, $maths] = $this->ouvert();
        $this->assertSame([TypeAnomalie::PresenceNonRelevee], $this->anomalies($maths));
        $this->relever($maths, $this->ama, 'present');

        $anomalie = ControleNotes::anomalies($this->feuille($maths))->sole();
        $this->assertSame(TypeAnomalie::NoteManquante, $anomalie['type']);
        $this->assertSame($this->ama->eleve_id, $anomalie['presence']->participation->inscription->eleve->id);
        $this->assertSame(['6e A', 'Maths', $examen->id, $maths->id], [
            $anomalie['feuille']->classeAnnuelle->libelle, $anomalie['feuille']->matiere->libelle, $anomalie['feuille']->examen->id, $anomalie['feuille']->epreuve->id,
        ]);

        $this->noter($maths, $this->ama, '0');
        $this->assertSame([], $this->anomalies($maths));
        $this->noter($maths, $this->ama, '');
        $this->assertNull(Note::sole()->valeur);
        $this->assertSame([TypeAnomalie::NoteManquante], $this->anomalies($maths));
    }

    /** REC-014, F-NOT-004, RB-NOT-005. */
    #[DataProvider('absences')]
    public function test_une_absence_garde_son_statut_sans_note(StatutNote $statut): void
    {
        [, $maths] = $this->ouvert(['regle_rattrapage' => 'meilleure_note']);
        $this->relever($maths, $this->ama, $statut->value, 'Certificat');

        $this->erreurSur("notes.{$this->presence($maths, $this->ama)->participation_id}", fn () => $this->noter($maths, $this->ama, '12'));
        $this->assertSame([$statut, 0, []], [$this->presence($maths, $this->ama)->statut, Note::count(), $this->anomalies($maths)]);
    }

    /** @return iterable<string, array{StatutNote}> */
    public static function absences(): iterable
    {
        foreach (StatutNote::cases() as $statut) {
            if ($statut !== StatutNote::Present) {
                yield $statut->value => [$statut];
            }
        }
    }

    /** @return list<TypeAnomalie> */
    private function anomalies(Epreuve $epreuve): array
    {
        return ControleNotes::anomalies($this->feuille($epreuve))->pluck('type')->all();
    }
}

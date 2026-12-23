<?php

namespace Tests\Feature\Actions;

use App\Actions\Examens\ChangerStatutExamen;
use App\Actions\Examens\EnregistrerEpreuve;
use App\Actions\Examens\ModifierExamen;
use App\Actions\Examens\RetirerEpreuve;
use App\Actions\Notes\ChangerEtatFeuille;
use App\Actions\Notes\CorrigerNote;
use App\Actions\Notes\EnregistrerAppreciation;
use App\Actions\Notes\SignalerAnomalie;
use App\Actions\Notes\TraiterAnomalie;
use App\Enums\EtatSaisie;
use App\Enums\StatutExamen;
use App\Enums\StatutNote;
use App\Enums\TypeAnomalie;
use App\Models\Appreciation;
use App\Models\Bareme;
use App\Models\Enseignant;
use App\Models\JournalAudit;
use App\Models\Note;
use App\Models\OperationNote;
use App\Models\Periode;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Autorisation\Cible;
use App\Support\Notes\ControleNotes;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PrepareUnExamen;
use Tests\TestCase;

/** F-NOT-001 à 008, F-AUD-004, RB-NOT-001 à 012. */
class NotesTest extends TestCase
{
    use PrepareUnExamen, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerEcole();
    }

    /** F-AUD-004, RB-NOT-008 : auteur, date, ancienne et nouvelle valeur. */
    public function test_chaque_changement_de_note_est_au_journal(): void
    {
        [, $maths] = $this->ouvert();
        $enseignant = $this->enseignantDe($this->classeA, $this->maths);
        $this->noter($maths, $this->ama, '12', $enseignant);
        $this->noter($maths, $this->ama, '12,00');
        $note = Note::sole();
        $this->assertSame([$enseignant->id, StatutNote::Present], [$note->auteur_id, $note->presence->statut]);

        $this->noter($maths, $this->ama, '14');
        $lignes = JournalAudit::query()->where('ressource', "note:{$note->id}")->orderBy('id')->get();
        $this->assertSame([['notes.saisir', $enseignant->id], ['notes.modifier', $this->proviseur->id]], $lignes->map(fn ($l) => [$l->operation, $l->user_id])->all());
        $this->assertEquals([12, 14], [$lignes[1]->ancienne_valeur['valeur'], $lignes[1]->nouvelle_valeur['valeur']]);
        $this->assertSame($this->proviseur->id, $note->fresh()->auteur_id);
    }

    /** F-NOT-007 : quatre étapes, et rien ne se saute. */
    public function test_une_feuille_suit_ses_etapes(): void
    {
        [, $maths] = $this->ouvert();
        $feuille = $this->feuille($maths);
        $this->noter($maths, $this->ama, '12');

        foreach (['validee', 'verrouillee', 'saisie'] as $etat) {
            $this->erreurSur('statut', fn () => $this->passer($feuille, $etat, 'Motif'));
        }

        $this->passer($feuille, 'soumise');
        $this->erreurSur('feuille', fn () => $this->noter($maths, $this->ama, '13'));
        $this->erreurSur('statut', fn () => $this->passer($feuille, 'verrouillee'));
        $this->erreurSur('motif', fn () => $this->passer($feuille, 'saisie'));
        $this->passer($feuille, 'saisie', 'Copie à revoir');
        $this->noter($maths, $this->ama, '13');
        $this->verrouiller($feuille);
        $this->erreurSur('feuille', fn () => $this->noter($maths, $this->ama, '14'));
        $this->erreurSur('presences', fn () => $this->relever($maths, $this->ama, 'present'));
        $this->erreurSur('motif', fn () => $this->passer($feuille, 'validee'));
        $this->passer($feuille, 'validee', 'Oubli');
        $this->passer($feuille, 'saisie', 'Oubli');

        $this->assertSame(['notes.soumettre', 'notes.renvoyer', 'notes.soumettre', 'notes.valider', 'notes.verrouiller', 'notes.deverrouiller', 'notes.renvoyer'],
            $feuille->operations()->orderBy('id')->pluck('operation')->all());
        $this->assertSame(EtatSaisie::EnSaisie, $this->feuille($maths, $this->classeB)->statut_saisie);
    }

    /** F-NOT-003, RB-NOT-013, N2 : une dérogation couvre une note oubliée, pas une présence inconnue. */
    public function test_une_note_manquante_bloque_la_validation_sauf_derogation(): void
    {
        [, $maths] = $this->ouvert();
        $feuille = $this->feuille($maths);
        $this->passer($feuille, 'soumise');
        $this->erreurSur('anomalies', fn () => $this->passer($feuille, 'validee', 'Copie perdue'));

        $this->relever($maths, $this->ama, 'present');
        $this->erreurSur('motif', fn () => $this->passer($feuille, 'validee'));
        $this->passer($feuille, 'validee', 'Copie perdue');

        $trace = OperationNote::query()->where('operation', 'notes.valider')->sole();
        $this->assertSame(['Copie perdue', 1], [$trace->motif, $trace->manquantes]);
        $this->assertSame(0, Note::count());
    }

    /** SEC-004, N1. */
    public function test_personne_ne_valide_ses_propres_notes_sauf_le_proviseur(): void
    {
        [, $maths, $francais] = $this->ouvert();
        $delegue = $this->delegue(Cible::etablissement(), 'notes.saisir', 'notes.soumettre', 'notes.valider');

        foreach ([$maths, $francais] as $epreuve) {
            $this->noter($epreuve, $this->ama, '12', $epreuve === $maths ? $delegue : null);
            $this->passer($this->feuille($epreuve), 'soumise', null, $delegue);
        }

        $this->erreurSur('feuille', fn () => $this->passer($this->feuille($maths), 'validee', null, $delegue));
        $this->passer($this->feuille($francais), 'validee', null, $delegue);
        $this->passer($this->feuille($maths), 'validee');
        $this->interdit($delegue, ChangerEtatFeuille::class, $this->feuille($maths), EtatSaisie::Verrouillee);
    }

    public function test_une_configuration_changee_se_valide_avant_les_notes(): void
    {
        [$examen, $maths] = $this->ouvert();
        $this->noter($maths, $this->ama, '12');
        $this->passer($this->feuille($maths), 'soumise');
        $this->fait(ModifierExamen::class, $examen, ['coefficient' => '2'], 'Décision');

        $this->erreurSur('configuration', fn () => $this->passer($this->feuille($maths), 'validee'));
    }

    /** F-NOT-008, RB-NOT-011 : possible après la clôture, impossible dans une année clôturée. */
    public function test_une_correction_garde_l_ancienne_valeur_et_son_auteur(): void
    {
        [$examen, $maths] = $this->ouvert(['classes' => [$this->classeA->id], 'matieres' => [$this->maths->id, $this->francais->id]]);
        $enseignant = $this->enseignantDe($this->classeA, $this->maths);
        $this->noter($maths, $this->ama, '12', $enseignant);
        $presence = $this->presence($maths, $this->ama);
        $corriger = fn (string $valeur, string $motif = 'Erreur de total') => fn () => $this->fait(CorrigerNote::class, $presence, $valeur, $motif);

        $this->erreurSur('feuille', $corriger('14'));
        $this->verrouiller($this->feuille($maths));
        $francais = $examen->epreuves()->where('matiere_id', $this->francais->id)->sole();
        $this->relever($francais, $this->ama, 'absence_injustifiee');
        $this->verrouiller($this->feuille($francais));
        $this->fait(ChangerStatutExamen::class, $examen, StatutExamen::Clos);

        $this->erreurSur('motif', $corriger('14', ' '));
        $this->erreurSur('valeur', $corriger('21'));
        $this->erreurSur('valeur', $corriger('12,0'));
        $this->erreurSur('eleve', fn () => $this->fait(CorrigerNote::class, $this->presence($francais, $this->ama), '10', 'Motif'));
        $this->interdit($enseignant, CorrigerNote::class, $presence, '14', 'Motif');

        $correction = $corriger('14')()->fresh();
        $this->assertSame(['12.00', '14.00', $enseignant->id, $this->proviseur->id, 'Erreur de total'],
            [$correction->ancienne_valeur, $correction->nouvelle_valeur, $correction->ancien_auteur_id, $correction->auteur_id, $correction->motif]);
        $corriger('15')();
        $this->assertSame([2, '15.00', EtatSaisie::Verrouillee], [Note::sole()->corrections()->count(), Note::sole()->valeur, $this->feuille($maths)->statut_saisie]);
        $this->erreurSur('examen', fn () => $this->passer($this->feuille($maths), 'validee', 'Motif'));

        $this->annee->update(['statut' => 'cloturee', 'est_courante' => false]);
        $this->erreurSur('annee', $corriger('16'));
    }

    /** F-NOT-006, RB-NOT-009. */
    public function test_une_anomalie_se_signale_puis_se_traite(): void
    {
        [, $maths] = $this->ouvert();
        $feuille = $this->feuille($maths);
        $enseignant = $this->enseignantDe($this->classeA, $this->maths);
        $this->noter($maths, $this->ama, '12');
        $anomalie = app(SignalerAnomalie::class)->executer($enseignant, $feuille, 'Copies inversées ?', $this->presence($maths, $this->ama));

        $this->assertSame([TypeAnomalie::Signalee], ControleNotes::anomalies($feuille)->pluck('type')->all());
        $this->erreurSur('eleve', fn () => $this->fait(SignalerAnomalie::class, $feuille, 'X', $this->presence($maths, $this->yao)));
        $this->passer($feuille, 'soumise');
        $this->erreurSur('motif', fn () => $this->passer($feuille, 'validee'));

        $this->interdit($enseignant, TraiterAnomalie::class, $anomalie, 'Non');
        $this->fait(TraiterAnomalie::class, $anomalie, 'Vérifié : tout est juste.');
        $this->erreurSur('anomalie', fn () => $this->fait(TraiterAnomalie::class, $anomalie, 'Encore'));
        $this->passer($feuille, 'validee');
        $this->assertSame('Copies inversées ?', $anomalie->fresh()->description);
    }

    public function test_le_suivi_compte_les_notes_dans_le_perimetre(): void
    {
        [$examen, $maths, $francais] = $this->ouvert();
        $this->inscrire($this->classeA);
        $this->noter($maths, $this->ama, '12');
        $this->relever($francais, $this->ama, 'dispense');
        $suivi = fn (User $u): array => ControleNotes::suivi($u, $examen)->orderBy('id')->get()
            ->mapWithKeys(fn ($f) => ["{$f->matiere->libelle} {$f->classeAnnuelle->libelle}" => [$f->attendues, $f->renseignees]])->all();

        $this->assertEquals(['Maths 6e A' => [1, 1], 'Maths 6e B' => [1, 0], 'Français 6e A' => [0, 0], 'Français 6e B' => [1, 0]], $suivi($this->proviseur));
        $this->assertSame(['Maths 6e A' => [1, 1]], $suivi($this->enseignantDe($this->classeA, $this->maths)));
        $this->assertSame([], Autorisation::limiter(Note::query(), $this->enseignantDe($this->classeB, $this->maths), 'notes.consulter')->pluck('id')->all());
    }

    /** RB-NOT-002, RB-NOT-005 : la configuration ne défait pas une note saisie. */
    public function test_une_note_saisie_protege_son_bareme_et_sa_presence(): void
    {
        [$examen, $maths] = $this->ouvert();
        $this->noter($maths, $this->ama, '12');
        $sur10 = Bareme::factory()->create(['note_minimale' => '0', 'note_maximale' => '10']);

        $this->erreurSur('bareme_id', fn () => $this->fait(EnregistrerEpreuve::class, $examen, ['bareme_id' => $sur10->id], $maths, 'Motif'));
        $this->erreurSur('date', fn () => $this->fait(EnregistrerEpreuve::class, $examen, ['date' => '2026-12-11'], $maths, 'Motif'));
        $this->erreurSur('presences', fn () => $this->relever($maths, $this->ama, 'absence_injustifiee'));
        $this->fait(EnregistrerEpreuve::class, $examen, ['bareme_id' => $maths->bareme_id, 'libelle' => 'Maths écrit'], $maths, 'Motif');

        $this->noter($maths, $this->ama, null);
        $this->relever($maths, $this->ama, 'absence_injustifiee');
        $this->fait(RetirerEpreuve::class, $maths, 'Annulée');
        $this->erreurSur('epreuve', fn () => $this->noter($maths, $this->ama, '12'));
        $this->assertSame(1, Note::count());
    }

    public function test_une_note_attend_l_epreuve(): void
    {
        [$examen] = $this->ouvert();
        $oral = $this->fait(EnregistrerEpreuve::class, $examen, ['matiere_id' => $this->maths->id, 'libelle' => 'Oral', 'date' => '2026-12-11'], null, 'Oubli');

        $this->erreurSur('epreuve', fn () => $this->noter($oral, $this->ama, '12'));
        $this->travelTo('2026-12-11 12:00:00');
        $this->noter($oral, $this->ama, '12');
        $this->assertSame('12.00', Note::sole()->valeur);
    }

    /** F-NOT-005, RB-NOT-012, N5, N6. */
    public function test_une_appreciation_revient_a_l_enseignant_ou_au_titulaire(): void
    {
        $enMaths = $this->enseignantDe($this->classeA, $this->maths);
        $titulaire = User::factory()->create()->assignRole('enseignant');
        $this->classeA->update(['titulaire_id' => Enseignant::factory()->create(['user_id' => $titulaire->id])->id]);
        $ecrire = fn (User $u, mixed $matiere, string $texte = 'Bon travail') => app(EnregistrerAppreciation::class)->executer($u->fresh(), $this->ama, $this->periode, $matiere, $texte);

        $ecrire($enMaths, $this->maths);
        $ecrire($titulaire, null);

        foreach ([[$enMaths, null], [$enMaths, $this->francais], [$titulaire, $this->maths]] as [$compte, $matiere]) {
            $this->assertThrows(fn () => $ecrire($compte, $matiere), AuthorizationException::class);
        }

        $this->erreurSur('texte', fn () => $ecrire($enMaths, $this->maths, str_repeat('a', 256)));
        $this->erreurSur('texte', fn () => $ecrire($enMaths, $this->maths, ' '));
        $ecrire($this->proviseur, $this->maths, 'Très bon travail');
        $this->assertSame(2, Appreciation::count());
        $trace = JournalAudit::query()->where('operation', 'notes.apprecier')->latest('id')->first();
        $this->assertSame(['Bon travail', 'Très bon travail'], [$trace->ancienne_valeur['texte'], $trace->nouvelle_valeur['texte']]);

        $futur = Periode::factory()->create(['annee_scolaire_id' => $this->annee->id, 'numero' => 2, 'date_debut' => '2027-01-04', 'date_fin' => '2027-03-26']);
        $this->erreurSur('periode', fn () => $this->fait(EnregistrerAppreciation::class, $this->ama, $futur, null, 'X'));
        $titulaire->forceFill(['statut' => 'desactive'])->save();
        $this->assertThrows(fn () => $ecrire($titulaire, null, 'X'), AuthorizationException::class);
    }

    public function test_la_base_refuse_les_doublons_et_les_melanges(): void
    {
        $note = Note::factory()->create();
        $this->assertThrows(fn () => Note::factory()->create(['participation_epreuve_id' => $note->participation_epreuve_id]), QueryException::class);

        $generale = Appreciation::factory()->create();
        $this->assertThrows(fn () => $generale->replicate(['cle_matiere'])->save(), QueryException::class);
        $this->assertThrows(fn () => $generale->update(['periode_id' => Periode::factory()->create()->id]), QueryException::class);
    }
}

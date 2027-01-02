<?php

namespace Tests\Feature\Livewire\Enseignant\Notes;

use App\Enums\EtatSaisie;
use App\Livewire\Enseignant\Notes\SaisirNotes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\PrepareUnExamen;
use Tests\TestCase;

/** Écran de saisie des notes (F-NOT-001, F-NOT-002, RB-NOT-004). */
class SaisirNotesTest extends TestCase
{
    use PrepareUnExamen, RefreshDatabase;

    public function test_a_valid_note_is_saved_then_submitted(): void
    {
        $this->preparerEcole();
        [, $maths] = $this->ouvert();
        $feuille = $this->feuille($maths);
        $participation = $this->presence($maths, $this->ama)->participation_id;
        $this->actingAs($this->enseignantDe($this->classeA, $this->maths));

        Livewire::test(SaisirNotes::class, ['classe' => (string) $feuille->id])
            ->assertSeeHtml('wire:click="enregistrer"')
            ->assertSeeHtml('wire:click="ouvrirConfirmation"')
            ->set("notes.{$participation}", '15,5')
            ->call('ouvrirConfirmation')
            ->assertSee('Soumettre au contrôle ?')
            ->assertSee('Confirmer la soumission')
            ->call('annuler')
            ->assertSet("notes.{$participation}", '15,5')
            ->call('ouvrirConfirmation')
            ->call('soumettre')
            ->assertHasNoErrors()
            ->assertDontSeeHtml('wire:click="enregistrer"')
            ->assertDontSeeHtml('wire:click="ouvrirConfirmation"');

        $this->assertSame('15.50', $this->presence($maths, $this->ama)->note->valeur);
        $this->assertSame(EtatSaisie::Soumise, $feuille->refresh()->statut_saisie);
    }

    public function test_a_note_above_the_scale_is_rejected(): void
    {
        $this->preparerEcole();
        [, $maths] = $this->ouvert();
        $participation = $this->presence($maths, $this->ama)->participation_id;

        Livewire::test(SaisirNotes::class, ['classe' => (string) $this->feuille($maths)->id])
            ->set("notes.{$participation}", '99')
            ->call('enregistrer')
            ->assertHasErrors("notes.{$participation}");

        $this->assertNull($this->presence($maths, $this->ama)->note);
    }

    /** REC-012 : deux corrections éloignées sont accessibles depuis les commandes. */
    public function test_le_resume_mene_aux_deux_notes_a_corriger_sur_une_grande_feuille(): void
    {
        $this->preparerEcole();
        for ($i = 0; $i < 39; $i++) {
            $this->inscrire($this->classeA);
        }
        [, $maths] = $this->ouvert();
        $page = Livewire::test(SaisirNotes::class, ['classe' => (string) $this->feuille($maths)->id]);
        $ids = array_keys($page->get('notes'));
        $this->assertCount(40, $ids);

        $page->set("notes.{$ids[0]}", '25')
            ->set("notes.{$ids[39]}", '95')
            ->call('enregistrer')
            ->assertSee('2 notes à vérifier')
            ->assertSeeHtml('href="#note-'.$ids[0].'"')
            ->assertSeeHtml('href="#note-'.$ids[39].'"')
            ->assertSeeHtml('aria-describedby="note-'.$ids[39].'-erreur"')
            ->assertSeeHtml('id="note-'.$ids[39].'-erreur"')
            ->set("notes.{$ids[0]}", '12')
            ->call('enregistrer')
            ->assertSee('1 note à vérifier')
            ->assertDontSeeHtml('href="#note-'.$ids[0].'"')
            ->assertSet("notes.{$ids[39]}", '95')
            ->set("notes.{$ids[39]}", '15')
            ->call('enregistrer')
            ->assertHasNoErrors()
            ->assertDontSee('notes à vérifier');
    }

    /** REC-014 : le refus doit mener à la justification de l'élève concerné, y compris après soumission. */
    public function test_la_justification_manquante_est_reliee_au_champ_et_au_resume(): void
    {
        $this->preparerEcole();
        [, $maths] = $this->ouvert();
        $feuille = $this->feuille($maths);
        $id = $this->presence($maths, $this->ama)->participation_id;

        $page = Livewire::test(SaisirNotes::class, ['classe' => (string) $feuille->id])
            ->set("statuts.{$id}", 'absence_justifiee')
            ->call('ouvrirConfirmation')
            ->call('soumettre')
            ->assertSet('confirmationOuverte', false)
            ->assertHasErrors("justifications.{$id}")
            ->assertSee('Indiquez la justification de l’absence.')
            ->assertSeeHtml('href="#justification-'.$id.'"')
            ->assertSeeHtml('aria-describedby="justification-'.$id.'-erreur"')
            ->assertSeeHtml('id="justification-'.$id.'-erreur"');

        $this->assertSame(EtatSaisie::EnSaisie, $feuille->refresh()->statut_saisie);
        $page->set("justifications.{$id}", 'Certificat médical')
            ->call('enregistrer')
            ->assertHasNoErrors()
            ->assertDontSeeHtml('href="#justification-'.$id.'"');
        $this->assertSame('Certificat médical', $this->presence($maths, $this->ama)->justification);
    }
}

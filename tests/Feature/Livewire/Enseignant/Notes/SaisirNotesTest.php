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

        Livewire::test(SaisirNotes::class, ['classe' => (string) $feuille->id])
            ->set("notes.{$participation}", '15,5')
            ->call('soumettre')
            ->assertHasNoErrors();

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
}

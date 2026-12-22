<?php

namespace Tests\Feature\Livewire\Enseignant\Notes;

use App\Enums\StatutNote;
use App\Livewire\Enseignant\Notes\SaisirNotes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Saisie des notes d'une classe (F-NOT-001, F-NOT-002, F-NOT-003, RB-NOT-004, RB-NOT-005). */
class SaisirNotesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connecter('enseignant');
    }

    public function test_note_fields_send_their_value_when_the_teacher_leaves_them(): void
    {
        Livewire::test(SaisirNotes::class, ['classe' => '5e-b'])
            ->assertSeeHtml('wire:model.live.blur="saisies.e1.note"')
            ->assertSeeHtml('wire:model.live.blur="saisies.e1.appreciation"');
    }

    public function test_note_above_the_scale_is_rejected_and_not_reported_as_saved(): void
    {
        $this->travelTo('2026-12-22 09:05:00');

        Livewire::test(SaisirNotes::class, ['classe' => '5e-b'])
            ->set('saisies.e1.note', '99')
            ->assertHasErrors('saisies.e1.note')
            ->assertSee('Note entre 0 et 20.')
            ->assertSet('enregistreA', '14:32');
    }

    public function test_valid_note_updates_the_saved_time(): void
    {
        $this->travelTo('2026-12-22 09:05:00');

        Livewire::test(SaisirNotes::class, ['classe' => '5e-b'])
            ->set('saisies.e1.note', '15,5')
            ->assertHasNoErrors()
            ->assertSet('enregistreA', '09:05');
    }

    public function test_submission_is_refused_while_a_note_is_invalid(): void
    {
        Livewire::test(SaisirNotes::class, ['classe' => '5e-b'])
            ->set('saisies.e3.note', '99')
            ->call('soumettre')
            ->assertHasErrors('saisies.e3.note')
            ->assertSet('soumise', false)
            ->assertSet('indexEleve', 2);
    }

    public function test_confirmation_does_not_open_while_a_note_is_invalid(): void
    {
        Livewire::test(SaisirNotes::class, ['classe' => '5e-b'])
            ->set('saisies.e1.note', '99')
            ->call('ouvrirConfirmation')
            ->assertHasErrors('saisies.e1.note')
            ->assertSet('confirmationOuverte', false);
    }

    public function test_submission_is_accepted_with_missing_notes(): void
    {
        Livewire::test(SaisirNotes::class, ['classe' => '5e-b'])
            ->call('soumettre')
            ->assertHasNoErrors()
            ->assertSet('soumise', true)
            ->assertSee('Saisie soumise au contrôle');
    }

    public function test_status_without_note_clears_the_note_instead_of_setting_zero(): void
    {
        Livewire::test(SaisirNotes::class, ['classe' => '5e-b'])
            ->set('saisies.e1.statut', StatutNote::AbsenceJustifiee->value)
            ->assertSet('saisies.e1.note', '');
    }
}

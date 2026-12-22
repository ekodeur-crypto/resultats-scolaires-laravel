<?php

namespace Tests\Feature\Livewire\Administration\Publication;

use App\Livewire\Administration\Publication\PreparerPublication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Préparation de la publication (F-PUB-001, F-PUB-002, RB-PUB-001). */
class PreparerPublicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connecter('proviseur');
    }

    public function test_confirmation_does_not_open_without_the_scheduled_date(): void
    {
        Livewire::test(PreparerPublication::class)
            ->set('quand', 'programmer')
            ->call('ouvrirConfirmation')
            ->assertHasErrors('dateProgrammee')
            ->assertSee('Indiquez la date et l’heure de publication.')
            ->assertSet('confirmationOuverte', false);
    }

    public function test_past_scheduled_date_is_rejected(): void
    {
        $this->travelTo('2026-12-22 10:00:00');

        Livewire::test(PreparerPublication::class)
            ->set('quand', 'programmer')
            ->set('dateProgrammee', '2026-12-21T08:00')
            ->call('ouvrirConfirmation')
            ->assertSee('La date de publication doit être dans le futur.')
            ->assertSet('confirmationOuverte', false);
    }

    public function test_dialog_closes_when_the_date_expires_before_publishing(): void
    {
        $this->travelTo('2026-12-22 10:00:00');
        $composant = Livewire::test(PreparerPublication::class)
            ->set('quand', 'programmer')
            ->set('dateProgrammee', '2026-12-22T10:15')
            ->call('ouvrirConfirmation')
            ->assertSet('confirmationOuverte', true);

        $this->travelTo('2026-12-22 10:20:00');

        $composant->call('publier')->assertHasErrors('dateProgrammee')->assertSet('confirmationOuverte', false);
    }

    public function test_class_that_is_not_ready_is_removed_from_the_selection(): void
    {
        Livewire::test(PreparerPublication::class)
            ->set('classesChoisies', ['6e-a', '5e-a'])
            ->call('publier')
            ->assertSet('classesChoisies', ['6e-a'])
            ->assertSee('1 classe publiée');
    }
}

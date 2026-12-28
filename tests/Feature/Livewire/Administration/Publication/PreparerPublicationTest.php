<?php

namespace Tests\Feature\Livewire\Administration\Publication;

use App\Livewire\Administration\Publication\PreparerPublication;
use App\Models\Publication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\PublieDesResultats;
use Tests\TestCase;

/** Écran de publication (F-PUB-001, F-PUB-002, RB-PUB-001). */
class PreparerPublicationTest extends TestCase
{
    use PublieDesResultats, RefreshDatabase;

    public function test_only_a_ready_class_is_published(): void
    {
        $this->preparerPublication();
        $this->trimestreValide();

        Livewire::test(PreparerPublication::class)
            ->set('source', "periode:{$this->periode->id}")
            ->set('classesChoisies', [(string) $this->classeA->id, '999999'])
            ->call('ouvrirConfirmation')
            ->assertSet('classesChoisies', [(string) $this->classeA->id])
            ->call('publier')
            ->assertHasNoErrors();

        $this->assertSame(1, Publication::query()->count());
    }

    public function test_nothing_is_published_without_a_class(): void
    {
        $this->preparerPublication();

        Livewire::test(PreparerPublication::class)->call('publier')->assertHasErrors('classesChoisies');

        $this->assertSame(0, Publication::query()->count());
    }
}

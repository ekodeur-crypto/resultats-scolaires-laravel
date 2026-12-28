<?php

namespace Tests\Feature\Livewire\Administration\Deliberations;

use App\Enums\StatutDecision;
use App\Livewire\Administration\Deliberations\DeliberationClasse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\PrepareUneDeliberation;
use Tests\TestCase;

/** Écran de délibération : un motif pour toute décision différente de la proposition (RB-DEL-005). */
class DeliberationClasseTest extends TestCase
{
    use PrepareUneDeliberation, RefreshDatabase;

    public function test_a_different_decision_needs_a_reason(): void
    {
        $this->preparerProgression();
        $this->anneeValidee([[$this->ama, '15', '14']]);
        $this->enVigueur();
        $this->deliberer();
        $decision = $this->decision();

        $page = Livewire::test(DeliberationClasse::class, ['classe' => (string) $this->classeA->id])
            ->set("decisions.{$decision->id}", (string) $this->redoublant->id)
            ->call('validerLesDecisions')
            ->assertHasErrors('general');

        $page->set("motifs.{$decision->id}", 'Décision du conseil')
            ->call('validerLesDecisions')
            ->assertHasNoErrors();

        $this->assertSame(StatutDecision::Validee, $decision->fresh()->statut);
    }
}

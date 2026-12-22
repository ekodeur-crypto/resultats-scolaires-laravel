<?php

namespace Tests\Feature\Livewire\Administration\Deliberations;

use App\Enums\DecisionDeliberation;
use App\Livewire\Administration\Deliberations\DeliberationClasse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Délibération d'une classe : un motif pour toute décision différente de la proposition (règles § 3). */
class DeliberationClasseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connecter('proviseur');
    }

    public function test_decision_different_from_the_proposal_is_refused_without_a_reason(): void
    {
        Livewire::test(DeliberationClasse::class, ['classe' => '6e-a'])
            ->call('validerLesDecisions')
            ->assertHasErrors('motifs.e7')
            ->assertHasNoErrors('motifs.e1')
            ->assertSee('Indiquez le motif de cette décision.')
            ->assertDontSee('Décisions validées');
    }

    public function test_decisions_are_validated_once_the_reason_is_given(): void
    {
        Livewire::test(DeliberationClasse::class, ['classe' => '6e-a'])
            ->set('motifs.e7', 'Décision du conseil de classe')
            ->call('validerLesDecisions')
            ->assertHasNoErrors()
            ->assertSee('Décisions validées');
    }

    public function test_reason_is_not_requested_when_the_decision_follows_the_proposal(): void
    {
        Livewire::test(DeliberationClasse::class, ['classe' => '6e-a'])
            ->assertSeeHtml('id="motif-e7"')
            ->set('decisions.e7', DecisionDeliberation::Admis->value)
            ->assertDontSeeHtml('id="motif-e7"')
            ->call('validerLesDecisions')
            ->assertHasNoErrors();
    }

    public function test_missing_decision_is_refused(): void
    {
        Livewire::test(DeliberationClasse::class, ['classe' => '6e-a'])
            ->set('decisions', [])
            ->call('validerLesDecisions')
            ->assertHasErrors('decisions.e1');
    }
}

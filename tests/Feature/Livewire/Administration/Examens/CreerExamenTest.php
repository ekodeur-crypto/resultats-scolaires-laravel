<?php

namespace Tests\Feature\Livewire\Administration\Examens;

use App\Enums\RegleRattrapage;
use App\Livewire\Administration\Examens\CreerExamen;
use App\Models\Examen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\PrepareUnExamen;
use Tests\TestCase;

/** Règle de rattrapage choisie à la création de l'examen (F-EXA-002, F-EXA-005). */
class CreerExamenTest extends TestCase
{
    use PrepareUnExamen, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerEcole();
    }

    private function formulaire(): Testable
    {
        return Livewire::test(CreerExamen::class)
            ->set('nom', 'Composition')
            ->set('type', (string) $this->type->id)
            ->set('periode', (string) $this->periode->id)
            ->set('debut', '2026-12-01')
            ->set('fin', '2026-12-12')
            ->set('classes', [(string) $this->classeA->id]);
    }

    public function test_the_chosen_retake_rule_is_saved(): void
    {
        $this->formulaire()->set('rattrapage', 'meilleure_note')->call('enregistrerBrouillon')->assertHasNoErrors();

        $this->assertSame(RegleRattrapage::MeilleureNote, Examen::query()->sole()->regle_rattrapage);
    }

    public function test_without_a_choice_the_exam_type_decides(): void
    {
        $this->type->update(['regle_rattrapage_defaut' => RegleRattrapage::DerniereNote]);

        $this->formulaire()->call('enregistrerBrouillon')->assertHasNoErrors();

        $this->assertSame(RegleRattrapage::DerniereNote, Examen::query()->sole()->regle_rattrapage);
    }

    public function test_an_unknown_retake_rule_is_refused(): void
    {
        $this->formulaire()->set('rattrapage', 'inventee')->call('enregistrerBrouillon')->assertHasErrors('rattrapage');

        $this->assertSame(0, Examen::query()->count());
    }
}

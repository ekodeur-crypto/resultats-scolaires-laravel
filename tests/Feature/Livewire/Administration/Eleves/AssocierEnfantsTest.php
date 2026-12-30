<?php

namespace Tests\Feature\Livewire\Administration\Eleves;

use App\Livewire\Administration\Eleves\AssocierEnfants;
use App\Models\Eleve;
use App\Models\ParentEleve;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Association parent-élève (F-PAR-002, SEC-003). */
class AssocierEnfantsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connecter('proviseur');
    }

    public function test_typed_text_alone_never_associates_a_student(): void
    {
        $parent = ParentEleve::factory()->create();

        Livewire::test(AssocierEnfants::class, ['parent' => (string) $parent->id])
            ->set('recherche', 'agbeko')
            ->call('enregistrer')
            ->assertHasErrors('recherche');

        $this->assertSame(0, $parent->enfants()->count());
    }

    public function test_the_chosen_student_is_associated(): void
    {
        $parent = ParentEleve::factory()->create();
        $eleve = Eleve::factory()->create(['nom' => 'Agbéko']);

        Livewire::test(AssocierEnfants::class, ['parent' => (string) $parent->id])
            ->set('recherche', 'agbeko')
            ->call('choisir', (string) $eleve->id)
            ->set('lien', 'tuteur')
            ->call('enregistrer')
            ->assertHasNoErrors()
            ->assertSet('eleveChoisi', null);

           $this->assertSame([$eleve->id], $parent->enfants()->pluck('eleves.id')->all());

    }
}

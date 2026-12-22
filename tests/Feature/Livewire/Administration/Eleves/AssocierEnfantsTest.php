<?php

namespace Tests\Feature\Livewire\Administration\Eleves;

use App\Livewire\Administration\Eleves\AssocierEnfants;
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

    public function test_search_lists_every_matching_student_not_yet_associated(): void
    {
        Livewire::test(AssocierEnfants::class, ['parent' => 'dogbe-kossi'])
            ->set('recherche', 'agbeko')
            ->assertViewHas('resultats', fn (array $resultats): bool => array_keys($resultats) === ['agbeko-ama', 'agbeko-kofi'])
            ->set('recherche', 'dogbe')
            ->assertViewHas('resultats', []);
    }

    public function test_search_ignores_accents_and_word_order_and_accepts_the_student_number(): void
    {
        Livewire::test(AssocierEnfants::class, ['parent' => 'dogbe-kossi'])
            ->set('recherche', 'Kofi Agbéko')
            ->assertViewHas('resultats', fn (array $resultats): bool => array_keys($resultats) === ['agbeko-kofi'])
            ->set('recherche', '2026-0413')
            ->assertViewHas('resultats', fn (array $resultats): bool => array_keys($resultats) === ['agbeko-ama']);
    }

    public function test_typed_text_alone_never_associates_a_student(): void
    {
        Livewire::test(AssocierEnfants::class, ['parent' => 'dogbe-kossi'])
            ->set('recherche', 'agbeko')
            ->call('enregistrer')
            ->assertHasErrors('recherche')
            ->assertSee('Choisissez un élève dans la liste.')
            ->assertSet('associes', [['eleve' => 'dogbe-yawo', 'lien' => 'pere']]);
    }

    public function test_chosen_student_is_associated_with_the_selected_link(): void
    {
        Livewire::test(AssocierEnfants::class, ['parent' => 'dogbe-kossi'])
            ->set('recherche', 'agbeko')
            ->call('choisir', 'agbeko-kofi')
            ->set('lien', 'tuteur')
            ->call('enregistrer')
            ->assertHasNoErrors()
            ->assertSet('associes', [
                ['eleve' => 'dogbe-yawo', 'lien' => 'pere'],
                ['eleve' => 'agbeko-kofi', 'lien' => 'tuteur'],
            ]);
    }

    public function test_changing_the_search_forgets_the_chosen_student(): void
    {
        Livewire::test(AssocierEnfants::class, ['parent' => 'dogbe-kossi'])
            ->call('choisir', 'agbeko-kofi')
            ->set('recherche', 'tevi')
            ->assertSet('eleveChoisi', null);
    }

    public function test_unknown_or_already_associated_student_cannot_be_chosen(): void
    {
        Livewire::test(AssocierEnfants::class, ['parent' => 'dogbe-kossi'])
            ->call('choisir', 'inconnu')
            ->assertSet('eleveChoisi', null)
            ->call('choisir', 'dogbe-yawo')
            ->assertSet('eleveChoisi', null);
    }
}

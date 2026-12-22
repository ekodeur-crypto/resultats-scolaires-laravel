<?php

namespace Tests\Feature\Interface;

use App\Livewire\Administration\Annees\CreerAnnee;
use App\Livewire\Administration\Eleves\CreerEleve;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

/** Composants de formulaire partagés (DESIGN.md § 5 et 7, décision 0007). */
class ComposantsFormulaireTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connecter('proviseur');
    }

    public function test_field_in_error_points_to_its_message(): void
    {
        Livewire::test(CreerAnnee::class)
            ->assertDontSeeHtml('aria-describedby="nom-erreur"')
            ->set('nom', '')
            ->call('creer')
            ->assertSeeHtml('aria-describedby="nom-erreur"')
            ->assertSeeHtml('id="nom-erreur"');
    }

    public function test_select_in_error_shows_a_french_message(): void
    {
        Livewire::test(CreerEleve::class)
            ->set('niveau', 'inconnu')
            ->call('enregistrer')
            ->assertSeeHtml('aria-describedby="niveau-erreur"')
            ->assertSee('Le choix fait pour « niveau » n’est pas valide.');
    }

    public function test_success_message_scrolls_into_view(): void
    {
        Livewire::test(CreerAnnee::class)
            ->call('creer')
            ->assertSee('Année créée')
            ->assertSeeHtml('scrollIntoView');
    }

    public function test_unavailable_button_is_disabled_and_announced(): void
    {
        $this->blade('<x-ui.button bientot>Exporter</x-ui.button>')
            ->assertSee('disabled', false)
            ->assertSee('bientôt disponible');
    }

    /** Règle de revue de la décision 0007 : aucun sélecteur ni calendrier natif dans les vues. */
    public function test_views_use_no_native_select_or_date_input(): void
    {
        foreach (File::allFiles(resource_path('views')) as $vue) {
            $sansCommentaires = preg_replace('/\{\{--.*?--\}\}/s', '', $vue->getContents());

            $this->assertDoesNotMatchRegularExpression('/<select\b|type="(date|time|datetime-local)"/', $sansCommentaires, $vue->getRelativePathname());
        }
    }
}

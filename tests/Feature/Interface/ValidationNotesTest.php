<?php

namespace Tests\Feature\Interface;

use App\Enums\EtatSaisie;
use App\Enums\StatutExamen;
use App\Models\EpreuveClasse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Validation des notes d'une feuille (F-NOT-007). */
class ValidationNotesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connecter('proviseur');
    }

    public function test_submitted_sheet_offers_validation(): void
    {
        $feuille = EpreuveClasse::factory()->create(['statut_saisie' => EtatSaisie::Soumise]);

        $this->get(route('administration.notes.show', $feuille))
            ->assertOk()
            ->assertSee('Valider les notes');
    }

    public function test_validating_shows_only_the_success_message(): void
    {
        $feuille = EpreuveClasse::factory()->create(['statut_saisie' => EtatSaisie::Soumise]);
        $feuille->examen->update(['statut' => StatutExamen::Ouvert, 'configuration_validee_le' => now()]);
        $feuille->epreuve->update(['date' => today()]);

        $reponse = $this->followingRedirects()->post(route('administration.notes.valider', $feuille));

        $reponse->assertOk()->assertSee('Notes validées');
        $this->assertSame(EtatSaisie::Validee, $feuille->fresh()->statut_saisie);
        $this->assertDoesNotMatchRegularExpression('/^\s*\+\s|\s\+\s*$/m', strip_tags($reponse->getContent()));
    }
}

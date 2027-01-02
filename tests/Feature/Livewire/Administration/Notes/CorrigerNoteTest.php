<?php

namespace Tests\Feature\Livewire\Administration\Notes;

use App\Actions\Publication\DemanderCorrection;
use App\Enums\StatutDemandeCorrection;
use App\Livewire\Administration\Notes\CorrigerNote;
use App\Models\DemandeCorrection;
use App\Models\ParticipationEpreuve;
use App\Support\Autorisation\Cible;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\PublieDesResultats;
use Tests\TestCase;

/** Réponse à une demande de correction après publication (RB-PUB-007, RB-PUB-008, REC-023). */
class CorrigerNoteTest extends TestCase
{
    use PublieDesResultats, RefreshDatabase;

    private ParticipationEpreuve $presenceAma;

    private DemandeCorrection $demande;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerPublication();
        $examen = $this->trimestreValide();
        $this->publier();
        $this->presenceAma = $this->presence($examen->epreuves()->where('matiere_id', $this->maths->id)->sole(), $this->ama);
        $this->demande = $this->fait(DemanderCorrection::class, $this->presenceAma, '18', 'Total faux');
    }

    public function test_accepting_a_request_corrects_the_note(): void
    {
        Livewire::test(CorrigerNote::class)
            ->assertSee('Total faux')
            ->call('ouvrirReponse', $this->demande->id, true)
            ->call('repondre')
            ->assertHasNoErrors()
            ->assertDontSee('Total faux');

        $this->assertSame('18.00', $this->presenceAma->note()->value('valeur'));
        $this->assertSame(StatutDemandeCorrection::Acceptee, $this->demande->fresh()->statut);
    }

    public function test_refusing_a_request_needs_a_reason_and_keeps_the_note(): void
    {
        Livewire::test(CorrigerNote::class)
            ->call('ouvrirReponse', $this->demande->id, false)
            ->call('repondre')
            ->assertHasErrors('motifRefus')
            ->set('motifRefus', 'Copie vérifiée')
            ->call('repondre')
            ->assertHasNoErrors();

        $this->assertSame('14.00', $this->presenceAma->note()->value('valeur'));
        $this->assertSame(StatutDemandeCorrection::Refusee, $this->demande->fresh()->statut);
    }

    public function test_a_request_outside_the_scope_is_neither_shown_nor_answered(): void
    {
        $this->actingAs($this->delegue(Cible::sur($this->classeB), 'notes.corriger'));

        Livewire::test(CorrigerNote::class)
            ->assertOk()
            ->assertDontSee('Total faux')
            ->call('ouvrirReponse', $this->demande->id, true)
            ->assertNotFound();

        $this->assertSame(StatutDemandeCorrection::Ouverte, $this->demande->fresh()->statut);
    }
}

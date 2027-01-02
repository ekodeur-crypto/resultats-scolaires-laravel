<?php

namespace Tests\Feature\Livewire\Administration\Annees;

use App\Enums\StatutAnnee;
use App\Livewire\Administration\Annees\ListeAnnees;
use App\Models\AnneeScolaire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/** Préparation et activation d’une année (F-ANN-001, F-ANN-003, RB-ANN-007). */
class ListeAnneesTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['trimestre', 'Trimestre', 3])]
    #[TestWith(['semestre', 'Semestre', 2])]
    public function test_les_periodes_precedent_l_activation_et_le_decoupage_enregistre_est_fixe(string $type, string $libelle, int $nombre): void
    {
        $this->connecter('proviseur');
        $annee = AnneeScolaire::factory()->create(['intitule' => '2026-2027']);

        Livewire::test(ListeAnnees::class)
            ->assertSee('Définir les périodes')
            ->assertDontSeeHtml('wire:click="ouvrirActivation('.$annee->id.')"')
            ->call('ouvrirPeriodes', $annee->id)
            ->assertSee('Trimestres')
            ->assertSee('Semestres')
            ->set('typePeriodes', $type)
            ->call('enregistrerPeriodes')
            ->assertHasNoErrors()
            ->assertSet('periodesDe', null)
            ->assertSeeHtml('wire:click="ouvrirActivation('.$annee->id.')"')
            ->assertSee('Actions pour 2026-2027')
            ->call('ouvrirPeriodes', $annee->id)
            ->assertDontSeeHtml('wire:model.live="typePeriodes"')
            ->assertSee("Cette année est organisée en {$type}s")
            ->assertSee("{$libelle} {$nombre} : fin");

        $this->assertSame($nombre, $annee->periodes()->where('type', $type)->count());
        $this->assertFalse($annee->refresh()->est_courante);
    }

    public function test_un_chevauchement_cible_le_debut_sans_recharger_le_brouillon(): void
    {
        $this->connecter('proviseur');
        $annee = AnneeScolaire::factory()->create(['intitule' => '2026-2027']);
        $dates = [
            ['date_debut' => '2026-09-07', 'date_fin' => '2026-12-21'],
            ['date_debut' => '2026-12-21', 'date_fin' => '2027-03-30'],
            ['date_debut' => '2027-04-12', 'date_fin' => '2027-07-15'],
        ];

        $page = Livewire::test(ListeAnnees::class)
            ->call('ouvrirPeriodes', $annee->id)
            ->set('datesPeriodes', $dates)
            ->call('enregistrerPeriodes')
            ->assertHasErrors('datesPeriodes.1.date_debut')
            ->assertHasNoErrors('general')
            ->assertNotDispatched('toast')
            ->assertSet('periodesDe', $annee->id)
            ->assertSet('datesPeriodes', $dates)
            ->assertSeeHtml('aria-invalid="true"')
            ->assertSeeHtml('aria-describedby="p1-debut-erreur"')
            ->assertSeeHtml('id="p1-debut-erreur"')
            ->assertSee('Le 2e trimestre doit commencer après la fin du 1er.');

        $this->assertSame(0, $annee->periodes()->count());

        $page->set('datesPeriodes.1.date_debut', '2027-01-07')
            ->call('enregistrerPeriodes')
            ->assertHasNoErrors()
            ->assertSet('periodesDe', null);

        $dates[1]['date_debut'] = '2027-01-07';
        $page->call('ouvrirPeriodes', $annee->id)
            ->assertSet('datesPeriodes', $dates);
    }

    #[TestWith(['', 'Indiquez la date de fin.'])]
    #[TestWith(['2027-02-30', 'Choisissez une date valide.'])]
    #[TestWith(['2027-01-03', 'La fin doit être après le début de la période.'])]
    #[TestWith(['2027-07-16', 'La fin doit être au plus tard le 15/07/2027.'])]
    public function test_une_fin_de_semestre_invalide_est_signalee_sous_la_bonne_date(string $fin, string $message): void
    {
        $this->connecter('proviseur');
        $annee = AnneeScolaire::factory()->create(['intitule' => '2026-2027']);

        Livewire::test(ListeAnnees::class)
            ->call('ouvrirPeriodes', $annee->id)
            ->set('typePeriodes', 'semestre')
            ->set('datesPeriodes.1.date_fin', $fin)
            ->call('enregistrerPeriodes')
            ->assertHasErrors('datesPeriodes.1.date_fin')
            ->assertSeeHtml('aria-describedby="p1-fin-erreur"')
            ->assertSee($message)
            ->assertNotDispatched('toast');

        $this->assertSame(0, $annee->periodes()->count());
    }

    public function test_la_lecture_seule_indique_le_prerequis_sans_proposer_la_modification(): void
    {
        $this->connecter('administrateur_delegue');
        $annee = AnneeScolaire::factory()->create();

        Livewire::test(ListeAnnees::class)
            ->assertSee('Périodes à définir')
            ->assertDontSee('ouvrirPeriodes')
            ->assertDontSee('ouvrirActivation')
            ->call('ouvrirPeriodes', $annee->id)
            ->assertForbidden();
    }

    public function test_une_annee_cloturee_ne_propose_pas_de_modification(): void
    {
        $this->connecter('proviseur');
        AnneeScolaire::factory()->create(['statut' => StatutAnnee::Cloturee]);

        Livewire::test(ListeAnnees::class)
            ->assertSee('Clôturée')
            ->assertDontSee('ouvrirPeriodes')
            ->assertDontSee('ouvrirActivation');
    }
}

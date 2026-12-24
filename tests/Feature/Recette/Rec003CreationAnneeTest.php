<?php

namespace Tests\Feature\Recette;

use App\Actions\AnneesScolaires\ActiverAnnee;
use App\Actions\AnneesScolaires\CreerAnnee;
use App\Actions\AnneesScolaires\DefinirTrimestres;
use App\Enums\StatutAnnee;
use App\Models\AnneeScolaire;
use App\Models\Inscription;
use App\Models\JournalAudit;
use App\Models\OperationAnnee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** REC-003 : création d'une année scolaire, jusqu'à son activation (F-ANN-001, F-ANN-003). */
class Rec003CreationAnneeTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_annee_creee_puis_activee_devient_la_seule_annee_courante(): void
    {
        $proviseur = $this->connecter('proviseur');
        $ancienne = AnneeScolaire::factory()->courante()->create(['intitule' => '2025-2026']);

        $annee = app(CreerAnnee::class)->executer($proviseur, ['intitule' => '2026-2027', 'date_debut' => '2026-09-01', 'date_fin' => '2027-07-15']);
        $this->assertSame(StatutAnnee::EnPreparation, $annee->statut);
        $this->assertTrue(AnneeScolaire::courante()->is($ancienne));

        app(DefinirTrimestres::class)->executer($proviseur, $annee, [
            ['date_debut' => '2026-09-01', 'date_fin' => '2026-12-18'],
            ['date_debut' => '2027-01-04', 'date_fin' => '2027-03-26'],
            ['date_debut' => '2027-04-12', 'date_fin' => '2027-07-15'],
        ]);
        app(ActiverAnnee::class)->executer($proviseur, $annee);

        $this->assertTrue(AnneeScolaire::where('est_courante', true)->sole()->is($annee));
        $this->assertSame(['Trimestre 1', 'Trimestre 2', 'Trimestre 3'], $annee->periodes()->orderBy('numero')->pluck('libelle')->all());
        // L'ancienne année attend sa clôture, et aucun élève n'est inscrit tout seul (RB-ANN-004).
        $this->assertSame(StatutAnnee::Active, $ancienne->fresh()->statut);
        $this->assertSame(0, Inscription::count());
        $this->assertSame($proviseur->id, OperationAnnee::sole()->user_id);
        $this->assertSame('annees.activer', JournalAudit::latest('id')->first()->operation);
    }
}

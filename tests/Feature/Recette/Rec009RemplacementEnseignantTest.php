<?php

namespace Tests\Feature\Recette;

use App\Actions\Enseignants\AffecterEnseignant;
use App\Actions\Enseignants\RemplacerEnseignant;
use App\Enums\StatutAffectation;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Enseignant;
use App\Models\MatiereEnseignee;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ExecuteActions;
use Tests\TestCase;

/** REC-009 : remplacement d'un enseignant, ancienne affectation conservée (F-ENS-004, RB-ENS-004). */
class Rec009RemplacementEnseignantTest extends TestCase
{
    use ExecuteActions, RefreshDatabase;

    public function test_le_remplacant_prend_la_suite_et_l_ancienne_affectation_reste(): void
    {
        $this->travelTo('2026-12-22 10:00:00');
        $this->proviseur = $this->connecter('proviseur');
        $annee = AnneeScolaire::factory()->courante()->create(['intitule' => '2026-2027']);
        $classe = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $annee->id]);
        $matiere = MatiereEnseignee::factory()->create(['annee_scolaire_id' => $annee->id, 'niveau_id' => $classe->niveau_id])->matiere;
        [$avant, $apres] = User::factory(2)->create()->each(fn (User $u) => $u->assignRole('enseignant'))->all();
        [$ancien, $nouveau] = array_map(fn (User $u) => Enseignant::factory()->create(['user_id' => $u->id]), [$avant, $apres]);

        $affectation = $this->fait(AffecterEnseignant::class, $ancien, $classe, $matiere);
        $remplacement = $this->fait(RemplacerEnseignant::class, $affectation, $nouveau, ['nature' => 'definitif', 'debut' => '2026-12-22', 'motif' => 'Mutation']);

        $affectation->refresh();
        $this->assertSame([$ancien->id, '2026-12-21', StatutAffectation::Terminee], [$affectation->enseignant_id, $affectation->fin->toDateString(), $affectation->statut]);
        $this->assertSame([$affectation->id, $nouveau->id], [$remplacement->remplacee_id, $remplacement->remplacante->enseignant_id]);
        $this->assertSame(2, Affectation::count());
        $this->assertFalse(Autorisation::peut($avant->fresh(), 'eleves.consulter', $classe));
        $this->assertTrue(Autorisation::peut($apres->fresh(), 'eleves.consulter', $classe));
    }
}

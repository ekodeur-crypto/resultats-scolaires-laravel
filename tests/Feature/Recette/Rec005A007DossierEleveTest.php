<?php

namespace Tests\Feature\Recette;

use App\Actions\Eleves\ChangerClasse;
use App\Actions\Eleves\ChangerStatutInscription;
use App\Actions\Eleves\EnregistrerEleve;
use App\Actions\Eleves\PreparerInscription;
use App\Enums\StatutInscription;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\JournalAudit;
use App\Support\Eleves\ParcoursEleve;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ExecuteActions;
use Tests\TestCase;

/** REC-005 création d'un élève, REC-006 inscription annuelle, REC-007 changement de classe (F-ELE-001, 003, 006). */
class Rec005A007DossierEleveTest extends TestCase
{
    use ExecuteActions, RefreshDatabase;

    public function test_un_eleve_cree_inscrit_puis_change_de_classe_garde_son_historique(): void
    {
        $this->travelTo('2026-12-22 10:00:00');
        $this->proviseur = $this->connecter('proviseur');
        $annee = AnneeScolaire::factory()->courante()->create(['intitule' => '2026-2027']);
        [$premiere, $seconde] = ClasseAnnuelle::factory(2)->create(['annee_scolaire_id' => $annee->id]);

        // REC-005
        $eleve = $this->fait(EnregistrerEleve::class, ['nom' => 'Mensah', 'prenoms' => 'Ama', 'date_naissance' => '2012-03-04', 'sexe' => 'F']);
        $this->assertSame('2026-00001', $eleve->matricule);
        $this->assertSame(0, $eleve->inscriptions()->count());

        // REC-006
        $inscription = $this->fait(PreparerInscription::class, $eleve, $premiere);
        $this->fait(ChangerStatutInscription::class, $inscription, StatutInscription::EnAttenteValidation);
        $this->assertSame(0, $premiere->effectif(), 'Une inscription en attente ne compte pas (RB-ELE-004).');
        $inscription = $this->fait(ChangerStatutInscription::class, $inscription, StatutInscription::Validee);
        $this->assertSame([$annee->id, $premiere->id, 1], [$inscription->annee_scolaire_id, $inscription->classe_annuelle_id, $premiere->effectif()]);
        $this->assertNotNull($inscription->validee_le);

        // REC-007
        $this->fait(ChangerClasse::class, $inscription, $seconde, ['date_effet' => '2026-12-01', 'motif' => 'Choix d’option']);
        $ligne = ParcoursEleve::pour($this->proviseur, $eleve)->sole();
        $changement = $ligne->changementsClasse->sole();
        $this->assertSame($seconde->id, $ligne->classe_annuelle_id);
        $this->assertSame([$premiere->id, $seconde->id, 'Choix d’option'], [$changement->ancienne_id, $changement->nouvelle_id, $changement->motif]);
        $this->assertSame([0, 1], [$premiere->effectif(), $seconde->effectif()]);
        $this->assertSame('Choix d’option', JournalAudit::latest('id')->first()->motif);
    }
}

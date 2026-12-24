<?php

namespace Tests\Feature\Recette;

use App\Actions\Deliberations\PreparerInscriptions;
use App\Actions\Deliberations\ProposerDecision;
use App\Actions\Deliberations\ValiderDeliberation;
use App\Actions\Eleves\ChangerStatutInscription;
use App\Actions\Eleves\ModifierInscription;
use App\Enums\EtapeDecision;
use App\Enums\StatutDecision;
use App\Enums\StatutInscription;
use App\Enums\TypeInscription;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Inscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PrepareUneDeliberation;
use Tests\TestCase;

class Rec008A018ProgressionTest extends TestCase
{
    use PrepareUneDeliberation, RefreshDatabase;

    /** REC-008, F-DEL-006, RB-DEL-008, RB-ELE-005, RB-ELE-006. */
    public function test_rec_008_une_decision_validee_prepare_la_nouvelle_inscription(): void
    {
        $this->preparerProgression();
        $esi = $this->inscrire($this->classeA);
        $this->enVigueur();
        $this->anneeValidee([[$this->ama, '14', '12'], [$esi, '5', '6']]);
        $deliberation = $this->deliberer();
        $this->erreurSur('annee', fn () => $this->fait(PreparerInscriptions::class, $deliberation));
        $suivante = AnneeScolaire::factory()->create(['intitule' => '2027-2028', 'date_debut' => '2027-09-06', 'date_fin' => '2028-07-07']);

        // Une proposition automatique ne suffit jamais.
        $this->assertCount(0, $this->fait(PreparerInscriptions::class, $deliberation));
        $avant = $this->ama->fresh()->getAttributes();
        $this->fait(ValiderDeliberation::class, $deliberation);
        $this->assertCount(2, $this->fait(PreparerInscriptions::class, $deliberation));
        $this->assertCount(0, $this->fait(PreparerInscriptions::class, $deliberation));

        $nouvelle = fn (Inscription $i): Inscription => Inscription::query()->where(['eleve_id' => $i->eleve_id, 'annee_scolaire_id' => $suivante->id])->sole();
        $this->assertSame([TypeInscription::Passage, StatutInscription::EnPreparation, null], [$nouvelle($this->ama)->type, $nouvelle($this->ama)->statut, $nouvelle($this->ama)->classe_annuelle_id]);
        $this->assertSame(TypeInscription::Redoublement, $nouvelle($esi)->type);
        $this->assertSame($this->classeA->niveau_id, $nouvelle($esi)->decision->niveau_vise_id);
        $this->assertSame($avant, $this->ama->fresh()->getAttributes());

        // P2 : une personne choisit la classe, dans le niveau décidé.
        $sixieme = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $suivante->id, 'niveau_id' => $this->classeA->niveau_id]);
        $cinquieme = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $suivante->id, 'niveau_id' => $this->cinquieme->id]);
        $placer = fn (ClasseAnnuelle $c) => $this->fait(ModifierInscription::class, $nouvelle($this->ama), $c, ['date_effet' => '2027-09-06']);
        $this->erreurSur('classe', fn () => $placer($sixieme));
        $placer($cinquieme);
        $this->fait(ChangerStatutInscription::class, $nouvelle($this->ama), StatutInscription::EnAttenteValidation);
        $this->fait(ChangerStatutInscription::class, $nouvelle($this->ama), StatutInscription::Validee);
        $this->assertSame(StatutInscription::Validee, $nouvelle($this->ama)->statut);
    }

    /** REC-018, F-DEL-005, RB-DEL-004, RB-DEL-005, RB-DEL-007. */
    public function test_rec_018_chaque_etape_d_une_decision_reste_dans_l_historique(): void
    {
        $this->preparerProgression();
        $this->enVigueur();
        $this->anneeValidee([[$this->ama, '14', '12']]);
        $deliberation = $this->deliberer();

        $this->erreurSur('motif', fn () => $this->fait(ProposerDecision::class, $this->decision(), $this->redoublant));
        $this->fait(ProposerDecision::class, $this->decision(), $this->redoublant, ['motif' => 'Demande de la famille']);
        $this->erreurSur("decisions.{$this->decision()->id}.motif", fn () => $this->fait(ValiderDeliberation::class, $deliberation, [$this->decision()->id => ['type_decision_id' => $this->admis->id]]));
        $this->fait(ValiderDeliberation::class, $deliberation, [$this->decision()->id => ['type_decision_id' => $this->admis->id, 'motif' => 'Niveau suffisant']]);

        $decision = $this->decision();
        $this->assertSame([StatutDecision::Validee, $this->admis->id, $this->admis->id, 'Niveau suffisant', $this->proviseur->id],
            [$decision->statut, $decision->proposition_id, $decision->choix_id, $decision->motif, $decision->validee_par_id]);
        $this->assertNotNull($decision->validee_le);
        $this->assertSame([
            [EtapeDecision::PropositionAutomatique, $this->admis->id, null],
            [EtapeDecision::Proposition, $this->redoublant->id, 'Demande de la famille'],
            [EtapeDecision::Validation, $this->admis->id, 'Niveau suffisant'],
        ], $decision->operations()->orderBy('id')->get()->map(fn ($o): array => [$o->type, $o->type_decision_id, $o->motif])->all());
    }
}

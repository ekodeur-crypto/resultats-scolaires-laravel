<?php

namespace Tests\Feature\Recette;

use App\Actions\AnneesScolaires\CloturerAnnee;
use App\Actions\Deliberations\ValiderDeliberation;
use App\Actions\Publication\DemanderCorrection;
use App\Models\JournalAudit;
use App\Models\ParticipationEpreuve;
use App\Support\Archives\Archives;
use App\Support\Autorisation\Cible;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PublieDesResultats;
use Tests\Concerns\UtiliseDesSauvegardes;
use Tests\TestCase;

/** F-ARC-001 à 006, RB-ARC-001 à 006, RB-AUD-001, RB-AUD-002, RB-AUD-005. */
class Rec024A025ArchivesTest extends TestCase
{
    use PublieDesResultats, RefreshDatabase, UtiliseDesSauvegardes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerPublication();
        $this->preparerSauvegardes();
        $this->anneeValidee([[$this->ama, '14', '11']]);
        $this->enVigueur();
        $this->fait(ValiderDeliberation::class, $this->deliberer());
        $this->publier();
    }

    private function cloturer(): void
    {
        $this->fait(CloturerAnnee::class, $this->annee, 'Fin d’année', true);
    }

    public function test_rec_024_l_annee_cloturee_se_consulte_selon_les_droits(): void
    {
        $this->assertSame(0, Archives::annees($this->proviseur)->count());
        $this->cloturer();
        $annee = Archives::annees($this->proviseur)->sole();
        $this->assertSame(['2026-2027', 2, 2], [$annee->intitule, $annee->classes, $annee->eleves]);

        $parcours = Archives::parcours($this->proviseur, $this->ama->eleve)->sole();
        $this->assertSame(['6e A', 2, 'Admis', 1], [$parcours['inscription']->classeAnnuelle->libelle, $parcours['resultats']->whereIn('calcul.portee.value', ['periode', 'annee'])->count(), $parcours['decisions']->sole()->choix->libelle, $parcours['documents']->count()]);
        $this->assertNotNull($parcours['resultats']->first()->calcul->parametresCalcul);

        // La famille lit ce qui est publié : le trimestre, pas l'année.
        foreach ([$this->compteAma, $this->parentAma] as $compte) {
            $this->assertSame(['12,714'], Archives::parcoursPublie($compte, $this->ama->eleve)['2026-2027']->map(fn ($r) => $r->contenu['moyenne'])->all());
        }

        $this->assertThrows(fn () => Archives::parcoursPublie($this->compteYao, $this->ama->eleve), AuthorizationException::class);
        $this->assertThrows(fn () => Archives::parcours($this->compteAma, $this->ama->eleve), AuthorizationException::class);
        $this->assertThrows(fn () => Archives::annees($this->parentAma), AuthorizationException::class);
    }

    public function test_un_delegue_ne_voit_que_son_perimetre(): void
    {
        $this->cloturer();
        $delegue = $this->delegue(Cible::sur($this->classeA), 'archives.consulter_pedagogiques');

        $this->assertCount(1, Archives::parcours($delegue, $this->ama->eleve));
        $this->assertThrows(fn () => Archives::parcours($delegue, $this->yao->eleve), AuthorizationException::class);
        $this->assertThrows(fn () => Archives::annees($this->enseignantDe($this->classeA, $this->maths)), AuthorizationException::class);
    }

    /** F-ARC-006 : une archive se lit, elle ne se corrige pas. */
    public function test_une_archive_ne_se_modifie_pas(): void
    {
        $this->cloturer();
        $presence = $this->ama->eleve->inscriptions()->sole();
        $note = ParticipationEpreuve::query()->whereRelation('participation', 'inscription_id', $presence->id)->firstOrFail();

        $this->erreurSur('annee', fn () => $this->fait(DemanderCorrection::class, $note, '18', 'Total faux'));
        $this->erreurSur('annee', fn () => $this->publier());
        $this->erreurSur('annee', fn () => $this->calculer($this->periode));
    }

    /** REC-025 : du premier examen à la clôture, chaque étape a son auteur, sa date et sa ressource. */
    public function test_rec_025_le_cycle_complet_est_trace(): void
    {
        $this->cloturer();
        $traces = JournalAudit::query()->where('user_id', $this->proviseur->id)->get();
        $attendues = ['examens.creer', 'examens.valider_configuration', 'examens.ouvrir', 'notes.saisir', 'notes.valider', 'notes.verrouiller', 'examens.cloturer',
            'resultats.calculer', 'resultats.valider', 'deliberations.valider', 'documents.generer_releves', 'publications.publier', 'sauvegardes.declencher', 'annees.cloturer'];

        $this->assertSame([], array_values(array_diff($attendues, $traces->pluck('operation')->all())));
        $this->assertTrue($traces->every(fn (JournalAudit $t): bool => $t->date !== null && filled($t->ressource) && $t->resultat !== null));
        $cloture = $traces->firstWhere('operation', 'annees.cloturer');
        $this->assertSame(['active', 'cloturee', 'Fin d’année'], [$cloture->ancienne_valeur['statut'], $cloture->nouvelle_valeur['statut'], $cloture->motif]);
    }
}

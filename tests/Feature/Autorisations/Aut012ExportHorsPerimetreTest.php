<?php

namespace Tests\Feature\Autorisations;

use App\Actions\Documents\EnregistrerModele;
use App\Actions\Documents\ExporterClassement;
use App\Actions\Documents\ExporterListeEleves;
use App\Actions\Documents\ExporterNotes;
use App\Actions\Documents\ExporterRecapitulatif;
use App\Actions\Documents\GenererReleves;
use App\Actions\Documents\TelechargerReleves;
use App\Actions\Resultats\GenererClassement;
use App\Enums\FormatExport;
use App\Enums\PerimetreClassement;
use App\Enums\TypeDocument;
use App\Models\Document;
use App\Models\Etablissement;
use App\Models\User;
use App\Support\Autorisation\Cible;
use App\Support\Documents\Listes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CalculeDesResultats;
use Tests\TestCase;

/** AUT-012, SEC-010 : un export suit les mêmes limites que la consultation. */
class Aut012ExportHorsPerimetreTest extends TestCase
{
    use CalculeDesResultats, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerCalculs();
        Etablissement::factory()->create();
        [$examen, $maths, $francais] = $this->ouvert();

        foreach ([$this->ama, $this->yao] as $eleve) {
            $this->noter($maths, $eleve, '14');
            $this->noter($francais, $eleve, '11');
        }

        $this->clore($examen);
    }

    public function test_un_delegue_n_exporte_que_sa_classe(): void
    {
        [$calculA, $calculB] = [$this->officialiser($this->periode), $this->officialiser($this->periode, $this->classeB)];
        $classementB = $this->fait(GenererClassement::class, $this->periode, PerimetreClassement::Classe, $this->classeB);
        $delegue = $this->delegue(Cible::sur($this->classeA), 'documents.generer_releves', 'documents.generer_listes', 'resultats.exporter',
            'resultats.consulter', 'resultats.consulter_classements', 'eleves.consulter', 'notes.consulter');
        $pdf = FormatExport::Pdf;

        $sien = app(GenererReleves::class)->executer($delegue, $this->periode, $this->classeA)->sole();
        app(TelechargerReleves::class)->executer($delegue, [$sien->id]);
        app(ExporterListeEleves::class)->executer($delegue, $this->classeA, $pdf);
        app(ExporterRecapitulatif::class)->executer($delegue, $calculA, $pdf);

        $autre = $this->fait(GenererReleves::class, $this->periode, $this->classeB)->sole();
        $this->interdit($delegue, GenererReleves::class, $this->periode, $this->classeB);
        $this->interdit($delegue, GenererReleves::class, $this->periode, $this->classeA, $this->yao);
        $this->interdit($delegue, TelechargerReleves::class, [$sien->id, $autre->id]);
        $this->interdit($delegue, ExporterListeEleves::class, $this->classeB, $pdf);
        $this->interdit($delegue, ExporterNotes::class, $this->periode, $this->classeB, null, $pdf);
        $this->interdit($delegue, ExporterRecapitulatif::class, $calculB, $pdf);
        $this->interdit($delegue, ExporterClassement::class, $classementB, $pdf);
        $this->interdit($delegue, EnregistrerModele::class, TypeDocument::Releve, ['intitule' => 'X']);
    }

    /** Générer une liste ne donne pas le droit de lire ce qu'elle contient. */
    public function test_generer_ne_suffit_pas_sans_le_droit_de_consulter(): void
    {
        $delegue = $this->delegue(Cible::sur($this->classeA), 'documents.generer_listes');
        $this->interdit($delegue, ExporterListeEleves::class, $this->classeA, FormatExport::Excel);
        $this->interdit($delegue, ExporterNotes::class, $this->periode, $this->classeA, null, FormatExport::Excel);
    }

    public function test_un_enseignant_n_exporte_que_sa_matiere(): void
    {
        $enseignant = $this->enseignantDe($this->classeA, $this->maths);
        $this->interdit($enseignant, ExporterNotes::class, $this->periode, $this->classeA, $this->maths, FormatExport::Excel);
        $enseignant->givePermissionTo('documents.generer_listes');
        $enseignant = $enseignant->fresh();

        $this->assertNull(Listes::notes($enseignant, $this->periode, $this->classeA, $this->francais));
        $this->assertCount(3, Listes::notes($enseignant, $this->periode, $this->classeA, null)->colonnes);
    }

    /** L'élève et le parent n'ont rien avant la publication (lot 9). */
    public function test_un_eleve_n_obtient_aucun_releve_avant_la_publication(): void
    {
        $this->officialiser($this->periode);
        $releve = $this->fait(GenererReleves::class, $this->periode, $this->classeA)->sole();
        $eleve = User::factory()->create()->assignRole('eleve');
        $this->ama->eleve->update(['user_id' => $eleve->id]);

        $this->interdit($eleve, GenererReleves::class, $this->periode, $this->classeA, $this->ama);
        $this->interdit($eleve, TelechargerReleves::class, [$releve->id]);
        $this->assertSame(1, Document::count());
    }
}

<?php

namespace Tests\Feature\Actions;

use App\Actions\Configuration\ChangerLogo;
use App\Actions\Documents\EnregistrerModele;
use App\Actions\Documents\ExporterClassement;
use App\Actions\Documents\ExporterListeEleves;
use App\Actions\Documents\ExporterNotes;
use App\Actions\Documents\ExporterRecapitulatif;
use App\Actions\Documents\GenererReleves;
use App\Actions\Documents\TelechargerReleves;
use App\Actions\Notes\CorrigerNote;
use App\Actions\Resultats\GenererClassement;
use App\Enums\FormatExport;
use App\Enums\PerimetreClassement;
use App\Enums\StatutAnnee;
use App\Enums\TypeDocument;
use App\Models\Document;
use App\Models\Etablissement;
use App\Models\JournalAudit;
use App\Support\Documents\Fichier;
use App\Support\Documents\Listes;
use App\Support\Documents\Nombre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\Concerns\CalculeDesResultats;
use Tests\TestCase;

/** F-DOC-002, F-DOC-003, F-DOC-005, RB-DOC-001 à 007, décision 0014. */
class DocumentsTest extends TestCase
{
    use CalculeDesResultats, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerCalculs();
        Etablissement::factory()->create(['nom' => 'Complexe Scolaire Anne & Albert', 'couleur_principale' => '#1265B5']);
        $this->ama->eleve->update(['nom' => 'Mensah', 'prenoms' => 'Ama', 'matricule' => '2026-00001']);
    }

    private function releve(): Document
    {
        return $this->fait(GenererReleves::class, $this->periode, $this->classeA)->sole();
    }

    /** RB-DOC-001 à 003 : un document correspond exactement aux résultats validés dont il provient. */
    public function test_un_releve_reprend_exactement_les_resultats_valides(): void
    {
        $this->erreurSur('calcul', fn () => $this->releve());
        $this->examenClos([[$this->ama, '14', '11']]);
        $this->calculer($this->periode);
        $this->erreurSur('calcul', fn () => $this->releve());
        $calcul = $this->officialiser($this->periode);
        $this->fait(GenererClassement::class, $this->periode, PerimetreClassement::Classe, $this->classeA);

        $document = $this->releve();
        $contenu = $document->donnees();
        $this->assertSame([$this->resultat($calcul)->id, 1], [$document->resultat_id, $document->version]);
        $this->assertSame(['Complexe Scolaire Anne & Albert', 'Mensah', '2026-00001', '2026-2027', $this->periode->libelle, '6e A'],
            [$contenu['etablissement']['nom'], $contenu['eleve']['nom'], $contenu['eleve']['matricule'], $contenu['annee'], $contenu['periode'], $contenu['classe']]);
        $this->assertSame([['Français', '3', '11,000', '11/20'], ['Maths', '4', '14,000', '14/20']],
            array_map(fn (array $m): array => [$m['libelle'], $m['coefficient'], $m['moyenne'], $m['notes'][0]['note']], $contenu['matieres']));
        $this->assertSame(['12,714', 1, 1], [$contenu['moyenne'], $contenu['rang'], $contenu['effectif']]);
    }

    /** RB-DOC-004, RB-DOC-005, RB-DOC-007. */
    public function test_une_correction_cree_une_nouvelle_version_du_releve(): void
    {
        $examen = $this->examenClos([[$this->ama, '14', '11']]);
        $this->officialiser($this->periode);
        $premier = $this->releve();
        $this->assertTrue($premier->is($this->releve()));

        $this->fait(CorrigerNote::class, $this->presence($examen->epreuves()->where('matiere_id', $this->maths->id)->sole(), $this->ama), '18', 'Total faux');
        $this->erreurSur('calcul', fn () => $this->releve());
        $this->officialiser($this->periode, null, 'Correction');
        $second = $this->releve();

        $this->assertSame([2, '15,000'], [$second->version, $second->donnees()['moyenne']]);
        $this->assertSame('12,714', $premier->fresh()->donnees()['moyenne']);
        $page = ['document' => $second, 'precedente' => $premier->genere_le, ...$second->donnees()];
        $this->view('documents.releve', ['pages' => collect([$page])])->assertSee('Version 2')->assertSee('remplace la version du 10/12/2026')->assertSee('15,000');

        $this->assertThrows(fn () => $premier->update(['version' => 9]), LogicException::class);
        DB::table('documents')->where('id', $premier->id)->update(['contenu' => str_replace('12,714', '18,000', $premier->contenu)]);
        $this->erreurSur('documents', fn () => $this->fait(TelechargerReleves::class, [$premier->id]));
    }

    public function test_un_releve_annuel_montre_chaque_periode(): void
    {
        $this->examenClos([[$this->ama, '14', 'absence_justifiee']]);
        $this->officialiser($this->periode);
        $this->officialiser($this->annee);
        // Une année clôturée se consulte toujours (RB-ANN-007).
        $this->annee->forceFill(['statut' => StatutAnnee::Cloturee])->save();

        $contenu = $this->fait(GenererReleves::class, $this->annee, $this->classeA)->sole()->donnees();
        $this->assertNull($contenu['periode']);
        $this->assertSame([['libelle' => $this->periode->libelle, 'moyenne' => '14,000']], $contenu['periodes']);
        $this->assertSame([[null], ['14,000']], array_column($contenu['matieres'], 'periodes'));
    }

    /** RB-CFG-002 : intitulé, signataire et mentions viennent de l'école ; un ancien relevé garde les siens. */
    public function test_l_ecole_regle_le_modele_du_releve(): void
    {
        $this->examenClos([[$this->ama, '14', '11']]);
        $this->officialiser($this->periode);
        $ancien = $this->releve();
        $this->fait(EnregistrerModele::class, TypeDocument::Releve, ['intitule' => 'Bulletin provisoire', 'signataire_fonction' => 'La direction', 'mentions' => 'Aucun duplicata']);
        $this->fait(EnregistrerModele::class, TypeDocument::Releve, ['intitule' => 'Relevé officiel', 'signataire_fonction' => 'Le proviseur', 'mentions' => "Aucun <b>duplicata</b>\nÀ conserver"]);
        $nouveau = $this->releve();

        $this->assertSame(['Relevé de notes', 'Relevé officiel'], [$ancien->fresh()->donnees()['intitule'], $nouveau->donnees()['intitule']]);
        $this->view('documents.releve', ['pages' => collect([['document' => $nouveau, 'precedente' => null, ...$nouveau->donnees()]])])
            ->assertSee('Le proviseur')->assertSee('Aucun <b>duplicata</b>');
    }

    public function test_un_releve_se_telecharge_en_pdf_avec_le_logo(): void
    {
        Storage::fake('public');
        $this->fait(ChangerLogo::class, UploadedFile::fake()->image('logo.jpg', 60, 60));
        $this->examenClos([[$this->ama, '14', '11']]);
        $this->officialiser($this->periode);
        $fichier = $this->fait(TelechargerReleves::class, [$this->releve()->id]);

        $this->assertStringStartsWith('%PDF-', $fichier->contenu);
        $this->assertSame('releve-2026-00001-'.str($this->periode->libelle)->slug().'-2026-2027.pdf', $fichier->nom);
        $this->assertStringContainsString('no-store', $fichier->reponse()->headers->get('Cache-Control'));
        $this->assertSame(1, JournalAudit::where('operation', 'documents.telecharger_releves')->count());
    }

    /** F-DOC-005 : des nombres restent des nombres, un texte ne devient jamais une formule. */
    public function test_une_liste_excel_garde_les_nombres_et_neutralise_les_formules(): void
    {
        $this->ama->eleve->update(['nom' => '=1+1']);
        $examen = $this->examenClos([[$this->ama, '14.5', 'dispense']]);
        $feuille = $this->classeur($this->fait(ExporterNotes::class, $examen, $this->classeA, null, FormatExport::Excel));
        $ligne = collect($feuille->toArray(formatData: false))->search(fn (array $l): bool => $l[0] === '2026-00001') + 1;

        $this->assertSame([DataType::TYPE_STRING, '=1+1 Ama'], [$feuille->getCell("B{$ligne}")->getDataType(), $feuille->getCell("B{$ligne}")->getValue()]);
        $this->assertSame(['Dispensé', 14.5], [$feuille->getCell("C{$ligne}")->getValue(), $feuille->getCell("D{$ligne}")->getValue()]);
    }

    /** RB-DOC-001 : une note non validée est annoncée, pas montrée. */
    public function test_les_notes_non_validees_ne_sortent_pas(): void
    {
        [$examen, $maths, $francais] = $this->ouvert(['classes' => [$this->classeA->id]]);
        $this->noter($maths, $this->ama, '14');
        $this->noter($francais, $this->ama, '7');
        $this->erreurSur('notes', fn () => $this->fait(ExporterNotes::class, $examen, $this->classeA, null, FormatExport::Pdf));
        $this->verrouiller($this->feuille($maths));

        $tableau = Listes::notes($this->proviseur, $examen, $this->classeA, null);
        $this->assertCount(3, $tableau->colonnes);
        $this->assertSame('14', (string) $tableau->lignes[0][2]);
        $this->assertStringContainsString('Français', $tableau->remarques[0]);
        $this->assertStringStartsWith('%PDF-', $this->fait(ExporterNotes::class, $this->periode, $this->classeA, $this->maths, FormatExport::Pdf)->contenu);
    }

    public function test_les_autres_listes_s_exportent_dans_les_deux_formats(): void
    {
        $esi = $this->inscrire($this->classeA);
        $esi->eleve->update(['nom' => 'Abalo', 'prenoms' => 'Esi']);
        $this->examenClos([[$this->ama, '14', '11'], [$esi, 'dispense', 'dispense']]);
        $calcul = $this->officialiser($this->periode);
        $classement = $this->fait(GenererClassement::class, $this->periode, PerimetreClassement::Classe, $this->classeA);

        $this->assertSame(['Abalo', 'Mensah'], array_column(Listes::eleves($this->classeA)->lignes, 2));
        $this->assertSame([['1', 'Mensah Ama', '12,714'], ['Non classé', 'Abalo Esi', '']], array_map(fn (array $l): array => [(string) $l[0], $l[2], (string) $l[4]], Listes::classement($classement)->lignes));
        $this->assertSame(['Sans note', '12,714'], array_map(fn (array $l): string => (string) end($l), Listes::recapitulatif($calcul)->lignes));

        foreach (FormatExport::cases() as $format) {
            foreach ([
                $this->fait(ExporterListeEleves::class, $this->classeA, $format),
                $this->fait(ExporterClassement::class, $classement, $format),
                $this->fait(ExporterRecapitulatif::class, $calcul, $format),
            ] as $fichier) {
                $this->assertStringStartsWith($format === FormatExport::Pdf ? '%PDF-' : 'PK', $fichier->contenu);
            }
        }

        $ancien = $calcul->replicate(['cle_examen', 'cle_periode'])->fill(['version' => 9, 'statut' => 'provisoire']);
        $ancien->save();
        $this->erreurSur('calcul', fn () => $this->fait(ExporterRecapitulatif::class, $ancien, FormatExport::Pdf));
    }

    public function test_un_nombre_s_ecrit_sans_arrondir(): void
    {
        $this->assertSame(['12,714', '12', '12,7142', '14', '14,5', '0', '100'], array_map('strval', [
            Nombre::officiel('12.7140', 3), Nombre::officiel('12.0000', 0), Nombre::officiel('12.7142', 4),
            Nombre::simple('14.00'), Nombre::simple('14.50'), Nombre::simple('0.00'), Nombre::simple('100'),
        ]));
    }

    private function classeur(Fichier $fichier): Worksheet
    {
        $chemin = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($chemin, $fichier->contenu);

        try {
            return (new Xlsx)->load($chemin)->getActiveSheet();
        } finally {
            unlink($chemin);
        }
    }
}

<?php

namespace Tests\Feature\Recette;

use App\Actions\Documents\EnregistrerModeleBulletin;
use App\Actions\Documents\GenererBulletins;
use App\Actions\Documents\TelechargerBulletins;
use App\Actions\Examens\ChangerStatutExamen;
use App\Actions\Examens\ValiderConfiguration;
use App\Actions\Notes\EnregistrerSuivi;
use App\Enums\StatutExamen;
use App\Models\Affectation;
use App\Models\Document;
use App\Models\Enseignant;
use App\Models\Epreuve;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Models\JournalAudit;
use App\Models\Matiere;
use App\Models\TypeExamen;
use App\Support\Bulletins\MiseEnPage;
use Database\Seeders\ModeleBulletinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CalculeDesResultats;
use Tests\TestCase;

/** REC-019 : le bulletin se produit avec le modèle de l'école, à partir de résultats validés (F-DOC-001, décision 0017). */
class Rec019BulletinTest extends TestCase
{
    use CalculeDesResultats, RefreshDatabase;

    private Inscription $kofi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerCalculs();
        $this->reglages(['nombre_decimales' => 2, 'poids_classe' => '1', 'poids_composition' => '1']);
        $this->seed(ModeleBulletinSeeder::class);
        Etablissement::factory()->create(['nom' => 'École Test']);
        $this->kofi = $this->inscrire($this->classeA);
    }

    /** Deux notes de classe puis une composition ; Ama a 17,38 en Maths, comme sur le bulletin de référence. */
    private function trimestre(): void
    {
        $composition = $this->type;
        $this->type = TypeExamen::factory()->create(['code' => 'DEV', 'nature' => 'classe']);

        foreach ([['16.5', '18', '10', '12'], ['19', '18', '10', '12']] as $i => $notes) {
            $this->examenClos([[$this->ama, $notes[0], $notes[1]], [$this->kofi, $notes[2], $notes[3]]], ['intitule' => 'Devoir '.($i + 1)]);
        }

        $this->type = $composition;

        $this->examenClos([[$this->ama, '17', '18'], [$this->kofi, '10', '12']]);
        $this->officialiser($this->periode);
    }

    private function bulletin(?Inscription $eleve = null): Document
    {
        return $this->fait(GenererBulletins::class, $this->periode, $this->classeA, $eleve ?? $this->ama)->sole();
    }

    /** @param  array<string, mixed>  $mise */
    private function modele(array $mise = [], string $intitule = 'BULLETIN DE NOTES'): void
    {
        $this->fait(EnregistrerModeleBulletin::class, ['intitule' => $intitule, 'signataire_fonction' => 'Le Directeur', 'mise' => [...MiseEnPage::depart(), ...$mise]]);
    }

    public function test_rec_019_le_bulletin_reprend_les_resultats_valides_et_le_modele_de_l_ecole(): void
    {
        Affectation::factory()->create(['enseignant_id' => Enseignant::factory()->create(['nom' => 'Lawson', 'prenoms' => 'Afi'])->id, 'classe_annuelle_id' => $this->classeA->id, 'matiere_id' => $this->maths->id, 'debut' => '2026-09-01']);
        $this->modele([
            'groupes' => [['cle' => 'g1', 'libelle' => 'Sciences', 'matieres' => [$this->maths->id]]],
            'seuils' => [['minimum' => '16', 'libelle' => 'Très bien'], ['minimum' => '10', 'libelle' => 'Passable']],
        ]);
        $this->trimestre();
        $contenu = $this->bulletin()->donnees();
        [$sciences, $autres] = $contenu['groupes'];
        $maths = $sciences['lignes'][0];

        $this->assertSame(['Sciences', null], [$sciences['libelle'], $autres['libelle']], 'Une matière sans groupe reste affichée.');
        $this->assertSame([['16,5', '19'], '17,75', '17,00', '17,38'], [$maths['notes'], $maths['moyenne_classe'], $maths['composition'], $maths['moyenne']]);
        $this->assertSame(['69,50', '1er', 'LAWSON Afi', 'Très bien'], [$maths['total'], str_replace('re', 'er', $maths['rang']), $maths['professeur'], $maths['appreciation']], 'Total calculé sur la moyenne exacte (RB-CAL-008).');
        // (17,375 × 4 + 18 × 3) ÷ 7 = 17,642…
        $this->assertSame(['17,64', 'dix-sept virgule soixante-quatre', 'Très bien', 2], [$contenu['moyenne'], $contenu['lettres'], $contenu['mention'], $contenu['effectif']]);
        $this->assertSame(['17,64', '10,86'], [$contenu['statistiques']['forte'], $contenu['statistiques']['faible']]);
        $this->assertStringStartsWith('2e', $this->bulletin($this->kofi)->donnees()['rang']);
    }

    public function test_rec_019_un_ancien_bulletin_garde_son_modele(): void
    {
        $this->trimestre();
        $premier = $this->bulletin();
        $this->assertTrue($this->bulletin()->is($premier), 'Rien n’a changé : pas de nouvelle version.');

        $this->modele(intitule: 'BULLETIN TRIMESTRIEL');
        $second = $this->bulletin();

        $this->assertSame([1, 2], [$premier->version, $second->version]);
        $this->assertSame(['BULLETIN DE NOTES', 'BULLETIN TRIMESTRIEL'], [$premier->fresh()->donnees()['intitule'], $second->donnees()['intitule']]);
    }

    public function test_rec_019_le_pdf_tient_sur_une_page_par_eleve_et_se_journalise(): void
    {
        $this->trimestre();
        $ids = $this->fait(GenererBulletins::class, $this->periode, $this->classeA)->modelKeys();
        $fichier = $this->fait(TelechargerBulletins::class, $ids);

        $this->assertStringStartsWith('%PDF-', $fichier->contenu);
        $this->assertSame(2, preg_match_all('/\/Type \/Page\b(?!s)/', $fichier->contenu));
        $this->assertSame(1, JournalAudit::where('operation', 'documents.telecharger_bulletins')->count());
    }

    public function test_pas_de_bulletin_sans_resultats_valides_ni_modifie_hors_plateforme(): void
    {
        $this->erreurSur('calcul', fn () => $this->fait(GenererBulletins::class, $this->periode, $this->classeA));
        $this->trimestre();
        $document = $this->bulletin();
        Document::query()->toBase()->where('id', $document->id)->update(['contenu' => str_replace('17,64', '19,64', $document->contenu)]);

        $this->erreurSur('documents', fn () => $this->fait(TelechargerBulletins::class, [$document->id]));
    }

    public function test_une_matiere_de_coefficient_zero_s_affiche_sans_compter(): void
    {
        $ewe = $this->enseigner('0', 'Ewé');
        $examen = $this->creer(['classes' => [$this->classeA->id]]);
        [$maths, $francais, $langue] = array_map(fn (Matiere $m): Epreuve => $this->epreuve($examen, $m), [$this->maths, $this->francais, $ewe]);
        $this->fait(ValiderConfiguration::class, $examen);
        $examen = $this->fait(ChangerStatutExamen::class, $examen, StatutExamen::Ouvert);
        $this->remplir($maths, $this->ama, '10');
        $this->remplir($francais, $this->ama, '10');
        $this->remplir($langue, $this->ama, '19');

        foreach ([$maths, $francais, $langue] as $epreuve) {
            $this->remplir($epreuve, $this->kofi, '8');
        }

        $this->clore($examen);
        $this->officialiser($this->periode);
        $contenu = $this->bulletin()->donnees();

        $this->assertContains('Ewé', array_column($contenu['groupes'][0]['lignes'], 'matiere'));
        $this->assertSame(['10,00', '7'], [$contenu['moyenne'], $contenu['totaux']['coefficient']]);
    }

    public function test_le_titulaire_renseigne_absences_et_felicitations(): void
    {
        $titulaire = $this->enseignantDe($this->classeA, $this->maths);
        $this->interdit($titulaire, EnregistrerSuivi::class, $this->ama, $this->periode, [], []);
        $this->classeA->update(['titulaire_id' => $titulaire->enseignant->id]);
        $this->trimestre();
        app(EnregistrerSuivi::class)->executer($titulaire, $this->ama, $this->periode, ['absences' => '3 h', 'retards' => ''], ['felicitations']);

        $this->assertSame(['valeurs' => ['absences' => '3 h'], 'distinctions' => ['felicitations']], $this->bulletin()->donnees()['suivi']);
        $this->erreurSur('distinctions.0', fn () => $this->fait(EnregistrerSuivi::class, $this->ama, $this->periode, [], ['inconnue']));
        $this->erreurSur('valeurs', fn () => $this->fait(EnregistrerSuivi::class, $this->ama, $this->periode, ['inconnue' => '1'], []));
    }

    public function test_un_modele_incorrect_est_refuse(): void
    {
        $modele = fn (array $mise): array => ['intitule' => 'Bulletin', 'mise' => [...MiseEnPage::depart(), ...$mise]];

        $this->erreurSur('mise.seuils.0.minimum', fn () => $this->fait(EnregistrerModeleBulletin::class, $modele(['seuils' => [['minimum' => '21', 'libelle' => 'Trop']]])));
        $this->erreurSur('mise.groupes.0.libelle', fn () => $this->fait(EnregistrerModeleBulletin::class, $modele(['groupes' => [['cle' => 'g', 'libelle' => '', 'matieres' => []]]])));
        $this->erreurSur('mise.couleur', fn () => $this->fait(EnregistrerModeleBulletin::class, $modele(['couleur' => 'red;}'])));
        $this->interdit($this->enseignantDe($this->classeA, $this->maths), EnregistrerModeleBulletin::class, $modele([]));
    }
}

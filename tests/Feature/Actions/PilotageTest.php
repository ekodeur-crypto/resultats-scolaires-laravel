<?php

namespace Tests\Feature\Actions;

use App\Actions\AnneesScolaires\ActiverAnnee;
use App\Actions\AnneesScolaires\CloturerAnnee;
use App\Actions\AnneesScolaires\ControlerCloture;
use App\Actions\Configuration\ValiderParametres;
use App\Actions\Deliberations\PreparerInscriptions;
use App\Actions\Deliberations\ValiderDeliberation;
use App\Actions\Eleves\ModifierInscription;
use App\Actions\Notes\CorrigerNote;
use App\Actions\Statistiques\PreparerReglageStatistiques;
use App\Enums\OperationCritique;
use App\Enums\StatutAnnee;
use App\Enums\StatutInscription;
use App\Enums\TypeOperationAnnee;
use App\Models\AnneeScolaire;
use App\Models\Inscription;
use App\Models\Periode;
use App\Models\ReglageSauvegarde;
use App\Models\ReglageStatistiques;
use App\Models\Sauvegarde;
use App\Support\Autorisation\Cible;
use App\Support\Statistiques\StatistiquesResultats;
use App\Support\Statistiques\TableauDeBord;
use Database\Seeders\StatistiquesSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PublieDesResultats;
use Tests\Concerns\UtiliseDesSauvegardes;
use Tests\TestCase;

/** F-STA-001, F-STA-002, F-ANN-005, RB-STA-001 à 004, RB-ANN-005, décision 0016. */
class PilotageTest extends TestCase
{
    use PublieDesResultats, RefreshDatabase, UtiliseDesSauvegardes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerPublication();
        $this->preparerSauvegardes();
        $this->seed(StatistiquesSeeder::class);
    }

    /** Une école à une classe, dont tout est fait sauf la publication et l'année suivante. */
    private function anneePrete(): void
    {
        $this->yao->update(['statut' => StatutInscription::Annulee]);
        $this->anneeValidee([[$this->ama, '14', '11']]);
        $this->enVigueur();
        $this->fait(ValiderDeliberation::class, $this->deliberer());
    }

    private function anneeSuivante(): AnneeScolaire
    {
        $suivante = AnneeScolaire::factory()->create(['intitule' => '2027-2028', 'date_debut' => '2027-09-01', 'date_fin' => '2028-07-15', 'statut' => StatutAnnee::EnPreparation]);

        foreach ([1, 2, 3] as $numero) {
            Periode::factory()->create(['annee_scolaire_id' => $suivante->id, 'numero' => $numero]);
        }

        return $suivante;
    }

    public function test_les_points_bloquants_sont_nommes(): void
    {
        $this->ouvert();
        Inscription::factory()->create(['classe_annuelle_id' => $this->classeA->id, 'statut' => StatutInscription::EnPreparation]);
        $controle = $this->fait(ControlerCloture::class, $this->annee);

        $this->assertSame([
            'Examen « Composition » : ni clos ni annulé.', 'Feuilles de notes à verrouiller : 4.',
            "6e A, {$this->periode->libelle} : résultats non validés.", '6e A, année : résultats non validés.',
            "6e B, {$this->periode->libelle} : résultats non validés.", '6e B, année : résultats non validés.',
            '6e A : élèves sans décision validée : 1.', '6e B : élèves sans décision validée : 1.',
            'Inscriptions encore en préparation ou en attente : 1.',
        ], $controle->bloquants);
        $this->erreurSur('annee', fn () => $this->fait(CloturerAnnee::class, $this->annee));
        $this->assertSame([StatutAnnee::Active, 0], [$this->annee->fresh()->statut, Sauvegarde::count()]);
    }

    public function test_cloturer_une_annee_complete(): void
    {
        $this->anneePrete();
        $controle = $this->fait(ControlerCloture::class, $this->annee);
        $this->assertSame([], $controle->bloquants);
        $this->assertSame(["6e A, {$this->periode->libelle} : résultats non publiés : 1.", '6e A, année : résultats non publiés : 1.', 'Élèves sans inscription préparée pour l’année suivante : 1.'], $controle->avertissements);

        $this->publier();
        $this->publier($this->annee);
        $suivante = $this->anneeSuivante();
        $this->fait(PreparerInscriptions::class, $this->decision()->deliberation);
        $this->assertSame([], $this->fait(ControlerCloture::class, $this->annee)->avertissements);

        $annee = $this->fait(CloturerAnnee::class, $this->annee);
        // Toujours affichée, en lecture seule, jusqu'à l'activation de la suivante (V2).
        $this->assertSame([StatutAnnee::Cloturee, true], [$annee->fresh()->statut, $annee->fresh()->est_courante]);
        $this->assertSame(OperationCritique::Cloture, Sauvegarde::sole()->operation);
        $this->erreurSur('annee', fn () => $this->fait(ModifierInscription::class, $this->ama, $this->classeB, []));
        $this->erreurSur('annee', fn () => $this->fait(CloturerAnnee::class, $annee));
        $this->fait(ActiverAnnee::class, $suivante);
        $this->assertSame($suivante->id, AnneeScolaire::courante()->id);
    }

    /** V1 : malgré un blocage, sur demande explicite et avec un motif. */
    public function test_la_cloture_exceptionnelle_garde_les_anomalies(): void
    {
        $this->erreurSur('motif', fn () => $this->fait(CloturerAnnee::class, $this->annee, ' ', true));
        $this->fait(CloturerAnnee::class, $this->annee, 'Fermeture administrative', true);

        $operation = $this->annee->operations()->where('operation', TypeOperationAnnee::Cloture)->sole();
        $this->assertSame('Fermeture administrative', $operation->motif);
        $this->assertContains('6e A, année : résultats non validés.', $operation->anomalies['bloquants']);
    }

    /** RB-SAU-002 : pas de sauvegarde, pas de clôture. */
    public function test_sans_sauvegarde_l_annee_ne_se_cloture_pas(): void
    {
        config(['sauvegardes.cle' => null]);
        $this->erreurSur('sauvegarde', fn () => $this->fait(CloturerAnnee::class, $this->annee, 'Fermeture', true));
        $this->assertSame(StatutAnnee::Active, $this->annee->fresh()->statut);
    }

    public function test_l_ecole_choisit_les_autres_sauvegardes_prealables(): void
    {
        $suivante = $this->anneeSuivante();
        $this->fait(ActiverAnnee::class, $suivante);
        $this->assertSame(0, Sauvegarde::count());
        $suivante->update(['est_courante' => false]);
        ReglageSauvegarde::factory()->create(['operations' => [OperationCritique::ActivationAnnee]]);
        $this->fait(ActiverAnnee::class, $suivante);
        $this->assertSame(OperationCritique::ActivationAnnee, Sauvegarde::sole()->operation);
    }

    public function test_seul_le_proviseur_cloture(): void
    {
        $delegue = $this->delegue(Cible::etablissement(), 'annees.controler_cloture');
        $this->assertNotEmpty(app(ControlerCloture::class)->executer($delegue, $this->annee)->bloquants);
        $this->interdit($delegue, CloturerAnnee::class, $this->annee, 'Essai', true);
    }

    public function test_les_statistiques_ne_comptent_que_les_resultats_valides(): void
    {
        $this->examenClos([[$this->ama, '14', '11']]);
        $this->calculer($this->periode);
        $lire = fn (): array => StatistiquesResultats::lire($this->proviseur, $this->periode);
        $this->assertSame([0, ['6e A', '6e B']], [$lire()['effectif'], $lire()['perimetre']['non_validees']]);

        $this->officialiser($this->periode);
        $s = $lire();
        $this->assertSame([1, '12.714', null, ['6e A'], ['6e B']], [$s['effectif'], $s['moyenne'], $s['taux'], $s['perimetre']['classes'], $s['perimetre']['non_validees']]);
        $this->assertSame([0, 0, 1, 0], array_column($s['repartition'], 'effectif'));
        $this->assertSame([['Français', '11.000'], ['Maths', '14.000']], array_map(fn (array $m): array => [$m['matiere'], $m['moyenne']], $s['matieres']));
    }

    /** RB-STA-004 : une correction validée change les chiffres, sans rien relancer. */
    public function test_les_statistiques_suivent_les_corrections_et_le_seuil(): void
    {
        $examen = $this->trimestreValide();
        $regler = fn (?string $seuil) => $this->fait(ValiderParametres::class, $this->fait(PreparerReglageStatistiques::class, ['base' => '20', 'seuil_reussite' => $seuil, 'tranches' => ['0', '10', '20']]));
        $regler('10');
        $taux = fn (): ?string => StatistiquesResultats::lire($this->proviseur, $this->periode)['taux'];
        $this->assertSame('50.0', $taux());

        $this->fait(CorrigerNote::class, $this->presence($examen->epreuves()->where('matiere_id', $this->maths->id)->sole(), $this->yao), '15', 'Total faux');
        $this->assertSame('50.0', $taux());
        $this->officialiser($this->periode, $this->classeB, 'Correction');
        $this->assertSame('100.0', $taux());
        $regler('15');
        $this->assertSame('0.0', $taux());
        $this->assertSame(3, ReglageStatistiques::max('version'));
    }

    public function test_les_tranches_couvrent_toutes_les_notes(): void
    {
        $preparer = fn (array $d) => fn () => $this->fait(PreparerReglageStatistiques::class, $d + ['base' => '20', 'seuil_reussite' => '10', 'tranches' => ['0', '20']]);
        $this->erreurSur('tranches', $preparer(['tranches' => ['0', '10', '10', '20']]));
        $this->erreurSur('tranches', $preparer(['tranches' => ['5', '20']]));
        $this->erreurSur('tranches', $preparer(['tranches' => ['0', '15']]));
        $this->erreurSur('seuil_reussite', $preparer(['seuil_reussite' => '21']));
    }

    /** SEC-003 : un enseignant lit ses classes, dans ses matières. */
    public function test_les_statistiques_suivent_le_perimetre(): void
    {
        $this->trimestreValide();
        $enseignant = $this->enseignantDe($this->classeA, $this->maths);
        $refus = fn (callable $lecture) => $this->assertThrows($lecture, AuthorizationException::class);

        $this->assertSame(['Maths'], array_column(StatistiquesResultats::lire($enseignant, $this->periode, $this->classeA)['matieres'], 'matiere'));
        $this->assertSame(['6e A'], array_column(StatistiquesResultats::matiere($enseignant, $this->periode, $this->maths)['classes'], 'classe'));
        $this->assertSame(['6e A', '6e B'], array_column(StatistiquesResultats::matiere($this->proviseur, $this->periode, $this->maths)['classes'], 'classe'));
        $refus(fn () => StatistiquesResultats::matiere($enseignant, $this->periode, $this->francais));
        $refus(fn () => StatistiquesResultats::lire($enseignant, $this->periode, $this->classeB));
        $refus(fn () => StatistiquesResultats::lire($enseignant, $this->periode));
        $refus(fn () => StatistiquesResultats::lire($this->compteAma, $this->periode, $this->classeA));
        $refus(fn () => TableauDeBord::lire($enseignant));
    }

    public function test_le_tableau_de_bord(): void
    {
        $this->enseignantDe($this->classeA, $this->maths);
        [$examen, $maths] = $this->ouvert();
        $this->noter($maths, $this->ama, '14');
        $this->passer($this->feuille($maths), 'soumise');

        $this->assertSame(['annee' => '2026-2027', 'eleves' => 2, 'classes' => 2, 'enseignants' => 1, 'examens_ouverts' => 1, 'saisies_incompletes' => 3, 'notes_a_valider' => 1, 'resultats_a_valider' => 0], TableauDeBord::lire($this->proviseur));
        $this->annee->update(['est_courante' => false]);
        $this->assertNull(TableauDeBord::lire($this->proviseur));
    }
}

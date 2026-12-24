<?php

namespace Tests\Feature\Actions;

use App\Actions\Configuration\PreparerParametresCalcul;
use App\Actions\Configuration\ValiderParametres;
use App\Actions\Examens\ChangerStatutExamen;
use App\Actions\Examens\ModifierExamen;
use App\Actions\Examens\ValiderConfiguration;
use App\Actions\Notes\CorrigerNote;
use App\Actions\Resultats\CalculerResultats;
use App\Actions\Resultats\GenererClassement;
use App\Actions\Resultats\ValiderResultats;
use App\Enums\EtatResultat;
use App\Enums\PerimetreClassement;
use App\Enums\StatutCalcul;
use App\Enums\StatutExamen;
use App\Models\Calcul;
use App\Models\Inscription;
use App\Models\NoteRetenue;
use App\Models\ParametresCalcul;
use App\Models\ParametresNotation;
use App\Models\Periode;
use App\Models\Resultat;
use App\Models\ResultatMatiere;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Autorisation\Cible;
use App\Support\Resultats\ControleCalcul;
use Database\Seeders\ReglesCalculSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CalculeDesResultats;
use Tests\TestCase;

/** F-CAL-001 à 008, RB-CAL-001 à 015, décision 0012. */
class ResultatsTest extends TestCase
{
    use CalculeDesResultats, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerCalculs();
    }

    /** F-CAL-004, RB-NOT-005 : zéro, exclusion, et la trace de chaque épreuve. */
    public function test_une_absence_suit_sa_regle_et_reste_expliquee(): void
    {
        [$esi, $kofi, $afi] = [$this->inscrire($this->classeA), $this->inscrire($this->classeA), $this->inscrire($this->classeA)];
        $calcul = $this->calculer($this->examenClos([
            [$this->ama, 'absence_injustifiee', '14'], [$esi, 'non_evalue', '14'], [$kofi, 'absence_justifiee', '14'], [$afi, 'dispense', 'dispense'],
        ]));

        $this->assertSame(['6', '6', '14', null], array_map(fn (Inscription $i): ?string => $this->resultat($calcul, $i)->moyenne_exacte, [$this->ama, $esi, $kofi, $afi]));
        $this->assertSame(EtatResultat::SansNote, $this->resultat($calcul, $afi)->etat);

        $ligne = fn (Inscription $i): NoteRetenue => $this->resultat($calcul, $i)->matieres()->where('matiere_id', $this->maths->id)->sole()->notes()->sole();
        $this->assertSame([true, '0', null], [$ligne($this->ama)->retenue, $ligne($this->ama)->note_convertie, $ligne($this->ama)->valeur]);
        $this->assertSame([false, 'Exclue du calcul'], [$ligne($kofi)->retenue, $ligne($kofi)->raison]);
    }

    /** RB-NOT-013 : rien ne se calcule sur des notes non validées. */
    public function test_un_calcul_attend_des_notes_validees_et_une_configuration_valide(): void
    {
        [$examen, $maths, $francais] = $this->ouvert(['classes' => [$this->classeA->id]]);
        $this->noter($maths, $this->ama, '12');
        $this->noter($francais, $this->ama, '12');
        $this->erreurSur('calcul', fn () => $this->calculer($examen));

        $this->verrouiller($this->feuille($maths));
        $this->passer($this->feuille($francais), 'soumise');
        $this->passer($this->feuille($francais), 'validee');
        $calcul = $this->calculer($examen);
        $this->erreurSur('examens', fn () => $this->fait(ValiderResultats::class, $calcul));

        $this->fait(ModifierExamen::class, $examen, ['coefficient' => '2'], 'Décision');
        $this->erreurSur('calcul', fn () => $this->calculer($examen));
        $this->erreurSur('calcul', fn () => $this->calculer($examen, $this->classeB));
    }

    /** RB-NOT-004 : une copie perdue bloque la moyenne de l'élève, pas celle des autres. */
    public function test_une_note_manquante_acceptee_bloque_la_moyenne(): void
    {
        $esi = $this->inscrire($this->classeA);
        [$examen, $maths, $francais] = $this->ouvert(['classes' => [$this->classeA->id]]);
        $this->relever($maths, $this->ama, 'present');
        $this->noter($francais, $this->ama, '14');
        $this->noter($maths, $esi, '14');
        $this->noter($francais, $esi, '14');
        $this->clore($examen, 'Copie perdue');

        $calcul = $this->calculer($examen);
        $this->assertSame([EtatResultat::Bloque, null, '14'], [$this->resultat($calcul)->etat, $this->resultat($calcul)->moyenne_exacte, $this->resultat($calcul, $esi)->moyenne_exacte]);
        $this->erreurSur('motif', fn () => $this->fait(ValiderResultats::class, $calcul));
        $this->assertSame('Copie perdue', $this->fait(ValiderResultats::class, $calcul, 'Copie perdue')->motif_validation);
    }

    /** RB-CAL-012 : la version officielle reste jusqu'à la validation de la suivante. */
    public function test_une_correction_demande_un_recalcul_sans_effacer_l_ancien(): void
    {
        $examen = $this->examenClos([[$this->ama, '14', '11']]);
        $premier = $this->calculer($examen);
        $this->assertFalse(ControleCalcul::perime($premier));
        $maths = $examen->epreuves()->where('matiere_id', $this->maths->id)->sole();
        $this->fait(CorrigerNote::class, $this->presence($maths, $this->ama), '15', 'Total faux');
        $this->assertTrue(ControleCalcul::perime($premier));
        $this->erreurSur('calcul', fn () => $this->fait(ValiderResultats::class, $premier));

        $officiel = $this->officialiser($examen);
        $this->assertSame([StatutCalcul::Remplace, 2], [$premier->fresh()->statut, $officiel->version]);
        $this->fait(CorrigerNote::class, $this->presence($maths, $this->ama), '18', 'Total faux');
        $this->erreurSur('motif', fn () => $this->calculer($examen));
        $troisieme = $this->calculer($examen, null, 'Correction du 10 décembre');
        $this->assertSame(StatutCalcul::Valide, $officiel->fresh()->statut);

        $this->fait(ValiderResultats::class, $troisieme);
        $this->assertSame([StatutCalcul::Remplace, '93/7'], [$officiel->fresh()->statut, $this->resultat($officiel)->moyenne_exacte]);
        $this->assertSame('15', $this->resultat($troisieme)->moyenne_exacte);
        $this->erreurSur('calcul', fn () => $this->fait(ValiderResultats::class, $officiel));
    }

    /** RB-CFG-002 : de nouveaux réglages ne touchent pas un résultat ni un examen déjà configuré. */
    public function test_un_nouveau_reglage_ne_change_pas_l_ancien_resultat(): void
    {
        $examen = $this->examenClos([[$this->ama, '14', '11']]);
        $calcul = $this->officialiser($this->periode);
        $this->reglages(['nombre_decimales' => 4, 'mode_presentation' => 'troncature']);

        $this->assertFalse(ControleCalcul::perime($calcul));
        $this->assertSame('12.7140', $this->resultat($calcul)->moyenne_officielle);
        $this->assertSame('12.7142', $this->resultat($this->calculer($this->periode, null, 'Nouvelle règle'))->moyenne_officielle);
        $this->assertSame('12.7140', $this->resultat($this->calculer($examen))->moyenne_officielle);
    }

    /** RB-ELE-007 : l'élève est compté une fois, dans sa dernière classe, avec toutes ses notes. */
    public function test_un_changement_de_classe_garde_toutes_les_notes(): void
    {
        $this->examenClos([[$this->ama, '10', '10']]);
        $this->ama->update(['classe_annuelle_id' => $this->classeB->id]);
        $this->inscrire($this->classeA);
        $this->ouvertEtClos();

        $calculB = $this->calculer($this->periode, $this->classeB);
        $this->assertSame('12', $this->resultat($calculB, $this->ama)->moyenne_exacte);
        $this->assertSame(0, $this->calculer($this->periode)->resultats()->where('inscription_id', $this->ama->id)->count());
    }

    private function ouvertEtClos(): void
    {
        [$examen, $maths, $francais] = $this->ouvert(['date_debut' => '2026-12-01', 'date_fin' => '2026-12-14']);

        foreach (Inscription::query()->where('annee_scolaire_id', $this->annee->id)->get() as $eleve) {
            $this->noter($maths, $eleve, '14');
            $this->noter($francais, $eleve, '14');
        }

        $this->clore($examen);
    }

    /** F-CAL-008, R4, R5 : trois périodes, un élève arrivé en cours d'année, et des poids différents. */
    public function test_une_annee_reunit_ses_periodes(): void
    {
        $this->examenClos([[$this->ama, '14', '11']]);
        $this->erreurSur('calcul', fn () => $this->calculer($this->annee));
        $this->officialiser($this->periode);

        $second = Periode::factory()->create(['annee_scolaire_id' => $this->annee->id, 'numero' => 2, 'libelle' => 'Trimestre 2', 'date_debut' => '2027-01-04', 'date_fin' => '2027-03-26']);
        $this->erreurSur('calcul', fn () => $this->calculer($this->annee));
        $esi = $this->inscrire($this->classeA);
        $this->travelTo('2027-02-10 10:00:00');
        [$premier, $this->periode] = [$this->periode, $second];
        [$examen, $maths, $francais] = [$this->creer(['classes' => [$this->classeA->id], 'date_debut' => '2027-02-01', 'date_fin' => '2027-02-10']), null, null];
        $maths = $this->epreuve($examen, $this->maths, ['date' => '2027-02-01']);
        $francais = $this->epreuve($examen, $this->francais, ['date' => '2027-02-02']);
        $this->fait(ValiderConfiguration::class, $examen);
        $this->fait(ChangerStatutExamen::class, $examen, StatutExamen::Ouvert);

        foreach ([$this->ama, $esi] as $eleve) {
            $this->noter($maths, $eleve, '10');
            $this->noter($francais, $eleve, '10');
        }

        $this->clore($examen);
        $this->officialiser($second);

        $annuel = $this->officialiser($this->annee);
        // (89/7 + 10) ÷ 2, à partir des valeurs exactes.
        $this->assertSame(['159/14', '11.3570', false], [$this->resultat($annuel)->moyenne_exacte, $this->resultat($annuel)->moyenne_officielle, $this->resultat($annuel)->partiel]);
        $this->assertSame(['10', true], [$this->resultat($annuel, $esi)->moyenne_exacte, $this->resultat($annuel, $esi)->partiel]);
        $this->assertSame([2, 1], [$this->resultat($annuel)->sources()->count(), $this->resultat($annuel, $esi)->sources()->count()]);
        $this->assertSame('12', $this->resultat($annuel)->matieres()->where('matiere_id', $this->maths->id)->sole()->moyenne_exacte);

        $parametres = $this->fait(PreparerParametresCalcul::class, [
            'methode_moyenne_matiere' => 'ponderee', 'methode_moyenne_generale' => 'par_matiere', 'mode_presentation' => 'arrondi', 'nombre_decimales' => 3,
            'numerotation_ex_aequo' => 'standard', 'poids_periodes' => ['1' => '1', '2' => '2,5'], 'criteres' => [],
        ]);
        $this->fait(ValiderParametres::class, $parametres);
        // (89/7 + 10 × 2,5) ÷ 3,5
        $this->assertSame('528/49', $this->resultat($this->calculer($this->annee, null, 'Nouveaux poids'))->moyenne_exacte);

        $this->officialiser($premier, null, 'Relecture');
        $this->assertTrue(ControleCalcul::perime($annuel->fresh()->statut === StatutCalcul::Valide ? $annuel->fresh() : $annuel));
    }

    public function test_un_critere_de_departage_non_calculable_n_est_pas_ignore(): void
    {
        $this->fait(ValiderParametres::class, $this->fait(PreparerParametresCalcul::class, [
            'methode_moyenne_matiere' => 'ponderee', 'methode_moyenne_generale' => 'par_matiere', 'mode_presentation' => 'arrondi', 'nombre_decimales' => 3,
            'numerotation_ex_aequo' => 'standard', 'criteres' => [['critere' => 'Âge', 'sens' => 'croissant']],
        ]));
        $examen = $this->examenClos([[$this->ama, '14', '11']]);
        $this->officialiser($examen);

        $this->erreurSur('criteres', fn () => $this->fait(GenererClassement::class, $examen, PerimetreClassement::Classe, $this->classeA));
    }

    /** MP-001 § 3.9, SEC-003 : chacun dans son périmètre ; rien pour l'élève avant la publication. */
    public function test_les_resultats_restent_dans_le_perimetre(): void
    {
        [$examen, $maths, $francais] = $this->ouvert();

        foreach ([$this->ama, $this->yao] as $eleve) {
            $this->noter($maths, $eleve, '14');
            $this->noter($francais, $eleve, '11');
        }

        $this->clore($examen);
        $enMaths = $this->enseignantDe($this->classeA, $this->maths);
        $visibles = fn (User $u, string $modele): int => Autorisation::limiter($modele::query(), $u->fresh(), 'resultats.consulter')->count();
        $provisoire = $this->calculer($examen);
        $this->assertSame(0, $visibles($enMaths, ResultatMatiere::class));
        $this->fait(ValiderResultats::class, $provisoire);
        $this->officialiser($examen, $this->classeB);

        $eleve = User::factory()->create()->assignRole('eleve');
        $this->ama->eleve->update(['user_id' => $eleve->id]);
        $delegue = $this->delegue(Cible::sur($this->classeA), 'resultats.consulter', 'resultats.calculer', 'resultats.generer_classements');

        $this->assertSame([1, 0], [$visibles($enMaths, ResultatMatiere::class), $visibles($enMaths, Resultat::class)]);
        $this->assertSame([0, 0], [$visibles($eleve, Resultat::class), $visibles($eleve, ResultatMatiere::class)]);
        $this->assertSame([1, 1, 2], [$visibles($delegue, Calcul::class), $visibles($delegue, Resultat::class), $visibles($delegue, ResultatMatiere::class)]);
        $this->assertSame(2, $visibles($this->proviseur, Resultat::class));

        app(CalculerResultats::class)->executer($delegue, $examen, $this->classeA, 'Vérification');
        $this->interdit($delegue, CalculerResultats::class, $examen, $this->classeB, 'Motif');
        $this->interdit($delegue, ValiderResultats::class, Calcul::query()->latest('id')->first());
        app(GenererClassement::class)->executer($delegue, $examen, PerimetreClassement::Classe, $this->classeA);
        $this->interdit($delegue, GenererClassement::class, $examen, PerimetreClassement::Niveau, $this->classeA);
        $this->interdit($enMaths, CalculerResultats::class, $examen, $this->classeA);
    }

    /** RB-CFG-004 : les règles de l'école attendent la validation du proviseur, et ne remplacent rien. */
    public function test_les_regles_de_l_ecole_sont_preparees_sans_etre_en_vigueur(): void
    {
        $this->seed(ReglesCalculSeeder::class);
        $this->assertSame([1, 1], [ParametresNotation::count(), ParametresCalcul::count()]);

        ParametresNotation::query()->toBase()->delete();
        ParametresCalcul::query()->toBase()->delete();
        $this->seed(ReglesCalculSeeder::class);
        [$notation, $calcul] = [ParametresNotation::sole(), ParametresCalcul::sole()];
        $this->assertSame(['compter_zero', 'compter_zero', 2, '1.00', '1.00', false], [$notation->regle_absence_injustifiee->value, $notation->regle_non_evalue->value, $calcul->nombre_decimales, $calcul->poids_classe, $calcul->poids_composition, (bool) $calcul->est_courante]);
        $this->fait(ValiderParametres::class, $notation);
        $this->fait(ValiderParametres::class, $calcul);
        $this->assertTrue($calcul->fresh()->est_courante);
    }

    public function test_la_base_refuse_les_doublons_et_les_melanges(): void
    {
        $calcul = Calcul::factory()->create();
        $this->assertThrows(fn () => $calcul->replicate(['cle_examen', 'cle_periode'])->save(), QueryException::class);
        $this->assertThrows(fn () => $calcul->update(['periode_id' => Periode::factory()->create()->id]), QueryException::class);
        $resultat = Resultat::factory()->create();
        $this->assertThrows(fn () => $resultat->replicate()->save(), QueryException::class);
    }
}

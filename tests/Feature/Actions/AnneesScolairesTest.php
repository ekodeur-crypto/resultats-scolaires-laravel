<?php

namespace Tests\Feature\Actions;

use App\Actions\Administration\Droits\AttribuerPermission;
use App\Actions\AnneesScolaires\ActiverAnnee;
use App\Actions\AnneesScolaires\AnnulerReprise;
use App\Actions\AnneesScolaires\CreerAnnee;
use App\Actions\AnneesScolaires\DefinirPeriodes;
use App\Actions\AnneesScolaires\ModifierAnnee;
use App\Actions\AnneesScolaires\PreparerReprise;
use App\Actions\AnneesScolaires\ValiderReprise;
use App\Enums\StatutReprise;
use App\Enums\TypePeriode;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Coefficient;
use App\Models\JournalAudit;
use App\Models\MatiereEnseignee;
use App\Models\User;
use App\Support\Autorisation\Cible;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Cycle de vie d'une année et reprise de configuration (F-ANN-001 à 003, RB-ANN-001 à 004). */
class AnneesScolairesTest extends TestCase
{
    use RefreshDatabase;

    private const TRIMESTRES = [
        ['date_debut' => '2026-09-01', 'date_fin' => '2026-12-18'],
        ['date_debut' => '2027-01-04', 'date_fin' => '2027-03-26'],
        ['date_debut' => '2027-04-12', 'date_fin' => '2027-07-15'],
    ];

    private User $proviseur;

    private AnneeScolaire $annee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->proviseur = $this->connecter('proviseur');
        $this->annee = AnneeScolaire::factory()->create(['intitule' => '2026-2027']);
    }

    private function fait(string $action, mixed ...$donnees): mixed
    {
        return app($action)->executer($this->proviseur, ...$donnees);
    }

    private function erreurSur(string $champ, Closure $operation): void
    {
        try {
            $operation();
        } catch (ValidationException $refus) {
            $this->assertArrayHasKey($champ, $refus->errors());

            return;
        }

        $this->fail("L'opération aurait dû être refusée ({$champ}).");
    }

    #[DataProvider('anneesRefusees')]
    public function test_une_annee_incorrecte_est_refusee(array $saisie, string $champ): void
    {
        $this->erreurSur($champ, fn () => $this->fait(CreerAnnee::class, ['intitule' => '2027-2028', 'date_debut' => '2027-09-01', 'date_fin' => '2028-07-15', ...$saisie]));
        $this->assertSame(1, AnneeScolaire::count());
    }

    /** @return iterable<string, array{array<string, string>, string}> */
    public static function anneesRefusees(): iterable
    {
        yield 'intitulé déjà pris' => [['intitule' => '2026-2027'], 'intitule'];
        yield 'fin avant le début' => [['date_fin' => '2027-09-01'], 'date_fin'];
        yield 'date impossible' => [['date_debut' => '2027-02-30'], 'date_debut'];
    }

    #[DataProvider('trimestresRefuses')]
    public function test_des_trimestres_incoherents_sont_refuses(array $changement, string $champ): void
    {
        $this->erreurSur($champ, fn () => $this->fait(DefinirPeriodes::class, $this->annee, array_replace_recursive(self::TRIMESTRES, $changement)));
        $this->assertSame(0, $this->annee->periodes()->count());
    }

    /** @return iterable<string, array{array<int, array<string, string>>, string}> */
    public static function trimestresRefuses(): iterable
    {
        yield 'se chevauchent' => [[1 => ['date_debut' => '2026-12-18']], 'periodes.1.date_debut'];
        yield 'hors de l’année' => [[2 => ['date_fin' => '2027-07-16']], 'periodes.2.date_debut'];
        yield 'finit avant de commencer' => [[0 => ['date_fin' => '2026-08-01']], 'periodes.0.date_fin'];
    }

    public function test_les_trimestres_se_corrigent_sans_doublon_et_l_audit_ne_note_que_les_changements(): void
    {
        $this->erreurSur('periodes', fn () => $this->fait(DefinirPeriodes::class, $this->annee, array_slice(self::TRIMESTRES, 0, 2)));
        $this->fait(DefinirPeriodes::class, $this->annee, self::TRIMESTRES);
        $this->fait(DefinirPeriodes::class, $this->annee, array_replace_recursive(self::TRIMESTRES, [1 => ['date_fin' => '2027-03-30']]));

        $this->assertSame(3, $this->annee->periodes()->count());
        $this->assertSame(4, JournalAudit::count());
        $this->assertStringStartsWith('2027-03-26', JournalAudit::latest('id')->first()->ancienne_valeur['date_fin']);
    }

    public function test_modifier_les_dates_garde_trimestres_et_coefficients_dans_l_annee(): void
    {
        $matiere = MatiereEnseignee::factory()->create(['annee_scolaire_id' => $this->annee->id]);
        $coefficient = Coefficient::factory()->create(['matiere_enseignee_id' => $matiere->id, 'applicable_du' => '2026-09-01']);
        $saisie = ['intitule' => '2026-2027', 'date_debut' => '2026-09-07', 'date_fin' => '2027-07-15'];

        $this->fait(ModifierAnnee::class, $this->annee, $saisie);
        $this->assertSame('2026-09-07', $coefficient->fresh()->applicable_du->toDateString());

        $this->fait(ModifierAnnee::class, $this->annee, ['date_debut' => '2026-09-01'] + $saisie);
        $this->fait(DefinirPeriodes::class, $this->annee, self::TRIMESTRES);
        $this->erreurSur('date_fin', fn () => $this->fait(ModifierAnnee::class, $this->annee, $saisie));

        $this->fait(ActiverAnnee::class, $this->annee);
        $this->erreurSur('date_debut', fn () => $this->fait(ModifierAnnee::class, $this->annee, ['date_debut' => '2026-08-25'] + $saisie));
        $this->fait(ModifierAnnee::class, $this->annee, ['date_debut' => '2026-09-01', 'date_fin' => '2027-07-31'] + $saisie);
        $this->assertSame('2027-07-31', $this->annee->fresh()->date_fin->toDateString());
    }

    public function test_une_annee_ne_s_active_que_preparee(): void
    {
        $this->erreurSur('periodes', fn () => $this->fait(ActiverAnnee::class, $this->annee));
        $this->fait(DefinirPeriodes::class, $this->annee, self::TRIMESTRES);

        $source = ClasseAnnuelle::factory()->create();
        $reprise = $this->fait(PreparerReprise::class, $source->anneeScolaire, $this->annee, ['classes' => [$source->id]]);
        $this->erreurSur('reprise', fn () => $this->fait(ActiverAnnee::class, $this->annee));
        $this->fait(AnnulerReprise::class, $reprise);
        $this->assertSame(StatutReprise::Annulee, $reprise->statut);

        $this->fait(ActiverAnnee::class, $this->annee);
        $this->erreurSur('annee', fn () => $this->fait(ActiverAnnee::class, $this->annee));
        $this->erreurSur('reprise', fn () => $this->fait(ValiderReprise::class, $reprise));
    }

    public function test_une_reprise_incoherente_est_refusee(): void
    {
        $classe = ClasseAnnuelle::factory()->create();
        $source = $classe->anneeScolaire;
        $ailleurs = ClasseAnnuelle::factory()->create();
        $preparer = fn (array $elements, ?AnneeScolaire $cible = null) => fn () => $this->fait(PreparerReprise::class, $source, $cible ?? $this->annee, $elements);

        $this->erreurSur('classes', $preparer([]));
        $this->erreurSur('classes.0', $preparer(['classes' => [$ailleurs->id]]));
        $this->erreurSur('coefficients', $preparer(['classes' => [$classe->id], 'coefficients' => true]));
        $this->erreurSur('source', $preparer(['classes' => [$classe->id]], $source));
        $this->erreurSur('cible', $preparer(['classes' => [$classe->id]], AnneeScolaire::factory()->courante()->create()));

        $preparer(['classes' => [$classe->id]])();
        $this->erreurSur('cible', $preparer(['classes' => [$classe->id]]));
    }

    /** RB-ANN-003 : contrôlée à la validation, et tout ou rien. */
    public function test_la_validation_refuse_ce_qui_n_est_plus_utilisable_sans_rien_copier(): void
    {
        $classe = ClasseAnnuelle::factory()->create();
        $autre = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $classe->annee_scolaire_id]);
        $matiere = MatiereEnseignee::factory()->create(['annee_scolaire_id' => $classe->annee_scolaire_id, 'niveau_id' => null, 'classe_annuelle_id' => $autre->id]);

        $sansSaClasse = $this->fait(PreparerReprise::class, $classe->anneeScolaire, $this->annee, ['classes' => [$classe->id], 'matieres' => [$matiere->id]]);
        $this->erreurSur('reprise', fn () => $this->fait(ValiderReprise::class, $sansSaClasse));
        $this->assertSame(0, $this->annee->classesAnnuelles()->count());
        $this->fait(AnnulerReprise::class, $sansSaClasse);

        $reprise = $this->fait(PreparerReprise::class, $classe->anneeScolaire, $this->annee, ['classes' => [$classe->id]]);
        $classe->classe->update(['actif' => false]);
        $this->erreurSur('reprise', fn () => $this->fait(ValiderReprise::class, $reprise));
        $this->assertSame(0, $this->annee->classesAnnuelles()->count());
    }

    public function test_une_deuxieme_reprise_garde_ce_qui_existe_deja(): void
    {
        $classe = ClasseAnnuelle::factory()->create(['libelle' => 'Ancien nom']);
        $matiere = MatiereEnseignee::factory()->create(['annee_scolaire_id' => $classe->annee_scolaire_id]);
        $elements = ['classes' => [$classe->id], 'matieres' => [$matiere->id]];
        $reprendre = fn () => $this->fait(ValiderReprise::class, $this->fait(PreparerReprise::class, $classe->anneeScolaire, $this->annee, $elements));

        $reprendre();
        $this->annee->classesAnnuelles()->sole()->update(['libelle' => 'Nouveau nom']);
        $reprendre();

        $this->assertSame('Nouveau nom', $this->annee->classesAnnuelles()->sole()->libelle);
        $this->assertSame(1, $this->annee->matieresEnseignees()->count());
    }

    /** SEC-003 : un droit limité à une année ne suffit pas pour changer l'année courante de toute l'école. */
    public function test_activer_demande_un_droit_sur_tout_l_etablissement(): void
    {
        $delegue = User::factory()->create()->assignRole('administrateur_delegue');
        app(AttribuerPermission::class)->executer($this->proviseur, $delegue, 'annees.activer', [Cible::sur($this->annee)]);

        $this->assertThrows(fn () => app(ActiverAnnee::class)->executer($delegue->fresh(), $this->annee), AuthorizationException::class);
        $this->assertThrows(fn () => app(CreerAnnee::class)->executer($delegue->fresh(), []), AuthorizationException::class);
    }

    /** Décision 0017 : l'école a déjà travaillé en semestres ; une année garde le découpage choisi. */
    public function test_une_annee_peut_se_decouper_en_deux_semestres(): void
    {
        $semestres = [['date_debut' => '2026-09-01', 'date_fin' => '2027-01-29'], ['date_debut' => '2027-02-08', 'date_fin' => '2027-07-15']];
        $this->erreurSur('periodes', fn () => $this->fait(DefinirPeriodes::class, $this->annee, self::TRIMESTRES, TypePeriode::Semestre));
        $this->fait(DefinirPeriodes::class, $this->annee, $semestres, TypePeriode::Semestre);
        $this->erreurSur('type', fn () => $this->fait(DefinirPeriodes::class, $this->annee, self::TRIMESTRES));
        $this->fait(ActiverAnnee::class, $this->annee);

        $this->assertSame(['Semestre 1', 'Semestre 2'], $this->annee->periodes()->orderBy('numero')->pluck('libelle')->all());
    }
}

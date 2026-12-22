<?php

namespace Tests\Feature\Actions;

use App\Actions\Administration\Droits\AttribuerPermission;
use App\Actions\Configuration\ChangerEtatElement;
use App\Actions\Configuration\ChangerLogo;
use App\Actions\Configuration\EnregistrerBareme;
use App\Actions\Configuration\ModifierIdentite;
use App\Actions\Configuration\PreparerParametresCalcul;
use App\Actions\Configuration\PreparerParametresNotation;
use App\Actions\Configuration\ValiderParametres;
use App\Actions\Pedagogie\AssocierSeries;
use App\Actions\Pedagogie\EnregistrerClasse;
use App\Actions\Pedagogie\EnregistrerCycle;
use App\Actions\Pedagogie\EnregistrerMatiere;
use App\Actions\Pedagogie\EnregistrerNiveau;
use App\Actions\Pedagogie\EnregistrerSerie;
use App\Models\Bareme;
use App\Models\Classe;
use App\Models\ClasseAnnuelle;
use App\Models\Etablissement;
use App\Models\JournalAudit;
use App\Models\MatiereEnseignee;
use App\Models\Niveau;
use App\Models\ParametresCalcul;
use App\Models\ParametresNotation;
use App\Models\Serie;
use App\Models\User;
use App\Support\Autorisation\Cible;
use App\Support\Configuration\Manques;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Configuration de l'établissement, côté back (F-CFG-001 à 004, RB-CFG-001 à 005, REC-001). */
class ConfigurationTest extends TestCase
{
    use RefreshDatabase;

    private const NOTATION = [
        'base_commune' => '20', 'regle_absence_justifiee' => 'exclure_du_calcul', 'regle_absence_injustifiee' => 'compter_zero',
        'regle_dispense' => 'exclure_du_calcul', 'regle_non_evalue' => 'bloquer', 'note_hors_bareme' => 'refuser',
    ];

    private const CALCUL = [
        'methode_moyenne_matiere' => 'ponderee', 'methode_moyenne_generale' => 'par_matiere', 'mode_presentation' => 'arrondi',
        'nombre_decimales' => 2, 'numerotation_ex_aequo' => 'standard',
        'criteres' => [['critere' => 'Moyenne en mathématiques', 'sens' => 'decroissant'], ['critere' => 'Âge', 'sens' => 'croissant']],
    ];

    private User $proviseur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->proviseur = $this->connecter('proviseur');
    }

    /** @param  class-string  $action */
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

        $this->fail("La saisie aurait dû être refusée ({$champ}).");
    }

    /** REC-001 : partie de rien, la configuration initiale devient complète. */
    public function test_une_configuration_initiale_complete_leve_tous_les_manques(): void
    {
        $this->assertSame(['identite', 'baremes', 'notation', 'calcul', 'niveaux', 'classes', 'matieres'], array_keys(Manques::liste()));

        $this->fait(ModifierIdentite::class, ['nom' => 'Complexe Scolaire Anne & Albert', 'couleur_principale' => '#1265B5']);
        $this->fait(EnregistrerBareme::class, ['libelle' => 'Sur 20', 'note_minimale' => '0', 'note_maximale' => '20', 'pas' => '0,25']);
        $notation = $this->fait(PreparerParametresNotation::class, self::NOTATION);
        $calcul = $this->fait(PreparerParametresCalcul::class, self::CALCUL);
        $this->assertArrayHasKey('notation', Manques::liste());
        $this->fait(ValiderParametres::class, $notation);
        $this->fait(ValiderParametres::class, $calcul);

        $cycle = $this->fait(EnregistrerCycle::class, ['libelle' => 'Lycée', 'ordre' => 2]);
        $niveau = $this->fait(EnregistrerNiveau::class, ['cycle_id' => $cycle->id, 'code' => '2nde', 'libelle' => 'Seconde', 'ordre' => 5]);
        $serie = $this->fait(EnregistrerSerie::class, ['code' => 'S', 'libelle' => 'Scientifique', 'nature' => 'serie']);
        $this->fait(AssocierSeries::class, $niveau, [$serie->id]);
        $this->fait(EnregistrerClasse::class, ['niveau_id' => $niveau->id, 'serie_id' => $serie->id, 'code' => '2S1', 'nom' => '2nde S1']);
        $this->fait(EnregistrerMatiere::class, ['code' => 'MATH', 'libelle' => 'Mathématiques']);

        $this->assertSame([], Manques::liste());
        $this->assertSame(12, JournalAudit::where('user_id', $this->proviseur->id)->count());
    }

    public function test_l_identite_garde_une_seule_fiche_et_l_ancienne_valeur(): void
    {
        $this->fait(ModifierIdentite::class, ['nom' => 'CS2A', 'sigle' => '']);
        $this->fait(ModifierIdentite::class, ['nom' => 'Complexe Scolaire', 'telephone' => '+228 22 00 00 00']);
        $this->fait(ModifierIdentite::class, ['nom' => 'Complexe Scolaire']);

        $this->assertSame(1, Etablissement::count());
        $this->assertNull(Etablissement::sole()->sigle);
        $this->assertSame(2, JournalAudit::count());
        $this->assertSame('CS2A', JournalAudit::latest('id')->first()->ancienne_valeur['nom']);

        $this->erreurSur('nom', fn () => $this->fait(ModifierIdentite::class, ['nom' => ' ']));
        $this->erreurSur('couleur_principale', fn () => $this->fait(ModifierIdentite::class, ['nom' => 'A', 'couleur_principale' => 'red;}']));
    }

    public function test_le_logo_est_une_image_et_l_ancien_reste(): void
    {
        Storage::fake('public');
        $this->erreurSur('etablissement', fn () => $this->fait(ChangerLogo::class, UploadedFile::fake()->image('a.png')));

        $this->fait(ModifierIdentite::class, ['nom' => 'CS2A']);
        $ancien = $this->fait(ChangerLogo::class, UploadedFile::fake()->image('a.png'))->logo;
        $nouveau = $this->fait(ChangerLogo::class, UploadedFile::fake()->image('b.png'))->logo;

        $this->assertSame($nouveau, Etablissement::sole()->logo);
        Storage::disk('public')->assertExists([$ancien, $nouveau]);

        foreach ([UploadedFile::fake()->create('a.svg', 5, 'image/svg+xml'), UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')] as $fichier) {
            $this->erreurSur('logo', fn () => $this->fait(ChangerLogo::class, $fichier));
        }
    }

    #[DataProvider('baremesRefuses')]
    public function test_un_bareme_incoherent_est_refuse(array $saisie, string $champ): void
    {
        Bareme::factory()->create(['libelle' => 'Sur vingt']);

        $this->erreurSur($champ, fn () => $this->fait(EnregistrerBareme::class, ['libelle' => 'Neuf', 'note_minimale' => '0', 'note_maximale' => '20', ...$saisie]));
    }

    /** @return iterable<string, array{array<string, string>, string}> */
    public static function baremesRefuses(): iterable
    {
        yield 'maximum égal au minimum' => [['note_minimale' => '20'], 'note_maximale'];
        yield 'trois décimales' => [['note_maximale' => '20,125'], 'note_maximale'];
        yield 'négatif' => [['note_minimale' => '-1'], 'note_minimale'];
        yield 'pas nul' => [['pas' => '0'], 'pas'];
        yield 'pas qui ne tombe pas juste' => [['pas' => '0.3'], 'pas'];
        yield 'libellé déjà pris' => [['libelle' => 'SUR VINGT'], 'libelle'];
    }

    /** RB-CFG-002 : changer un barème utilisé fausserait les notes. */
    public function test_un_bareme_utilise_garde_ses_valeurs(): void
    {
        $bareme = $this->fait(EnregistrerBareme::class, ['libelle' => 'Sur 40', 'note_minimale' => '0', 'note_maximale' => '40,5', 'pas' => '']);
        $this->assertSame('40.50', $bareme->fresh()->note_maximale);
        MatiereEnseignee::factory()->create(['bareme_id' => $bareme->id]);

        $this->erreurSur('note_maximale', fn () => $this->fait(EnregistrerBareme::class, ['libelle' => 'Sur 40', 'note_minimale' => '0', 'note_maximale' => '50'], $bareme->fresh()));

        $this->fait(EnregistrerBareme::class, ['libelle' => 'Examen blanc', 'note_minimale' => '0', 'note_maximale' => '40.5'], $bareme->fresh());
        $this->fait(ChangerEtatElement::class, $bareme, false);
        $this->assertSame(['Examen blanc', '40.50', false], array_values($bareme->fresh()->only(['libelle', 'note_maximale', 'actif'])));
    }

    /** RB-CFG-002, RB-CFG-003 : une version validée se fige, la suivante la remplace sans l'effacer. */
    public function test_valider_une_version_remplace_l_ancienne_et_la_garde(): void
    {
        $premiere = $this->fait(PreparerParametresCalcul::class, self::CALCUL);
        $this->fait(ValiderParametres::class, $premiere);
        $seconde = $this->fait(PreparerParametresCalcul::class, [...self::CALCUL, 'mode_presentation' => 'troncature', 'criteres' => []]);
        $this->assertTrue(ParametresCalcul::firstWhere('est_courante', true)->is($premiere));

        $this->fait(ValiderParametres::class, $seconde);

        $this->assertTrue(ParametresCalcul::where('est_courante', true)->sole()->is($seconde));
        $this->assertSame($this->proviseur->id, $seconde->validee_par_id);
        $this->assertSame(['Moyenne en mathématiques', 'Âge'], $premiere->fresh()->criteresDepartage->pluck('critere')->all());
        $this->assertThrows(fn () => $premiere->fresh()->update(['nombre_decimales' => 0]), LogicException::class);
        $this->erreurSur('version', fn () => $this->fait(ValiderParametres::class, $premiere));
    }

    public function test_des_regles_incompletes_ou_inconnues_sont_refusees(): void
    {
        foreach ([['base_commune' => '0,00'], ['base_commune' => null], ['regle_dispense' => 'au_hasard']] as $saisie) {
            $this->erreurSur(array_key_first($saisie), fn () => $this->fait(PreparerParametresNotation::class, [...self::NOTATION, ...$saisie]));
        }

        foreach ([
            'nombre_decimales' => ['nombre_decimales' => 9],
            'mode_presentation' => ['mode_presentation' => null],
            'criteres.1.critere' => ['criteres' => [['critere' => 'Âge', 'sens' => 'croissant'], ['critere' => 'âge', 'sens' => 'croissant']]],
        ] as $champ => $saisie) {
            $this->erreurSur($champ, fn () => $this->fait(PreparerParametresCalcul::class, [...self::CALCUL, ...$saisie]));
        }

        $this->assertSame(0, ParametresNotation::count() + ParametresCalcul::count());
    }

    public function test_les_codes_et_les_ordres_ne_se_repetent_pas(): void
    {
        $niveau = Niveau::factory()->create(['code' => '6e', 'ordre' => 1]);
        $autre = ['cycle_id' => $niveau->cycle_id, 'code' => '5e', 'libelle' => 'Cinquième', 'ordre' => 2];

        $this->erreurSur('code', fn () => $this->fait(EnregistrerNiveau::class, [...$autre, 'code' => '6E']));
        $this->erreurSur('ordre', fn () => $this->fait(EnregistrerNiveau::class, [...$autre, 'ordre' => 1]));
        $this->fait(EnregistrerNiveau::class, $autre);

        $this->assertSame('5e', $niveau->niveauSuivant()->code);
        $this->fait(EnregistrerNiveau::class, [...$autre, 'code' => '6e', 'libelle' => 'Sixième', 'ordre' => 1], $niveau);
        $this->assertSame('Sixième', $niveau->fresh()->libelle);
    }

    public function test_une_classe_prend_une_serie_de_son_niveau(): void
    {
        [$niveau, $serie] = [Niveau::factory()->create(), Serie::factory()->create()];
        $saisie = ['niveau_id' => $niveau->id, 'serie_id' => $serie->id, 'code' => 'T1', 'nom' => 'Terminale 1'];

        $this->erreurSur('serie_id', fn () => $this->fait(EnregistrerClasse::class, $saisie));
        $this->fait(AssocierSeries::class, $niveau, [$serie->id]);
        $classe = $this->fait(EnregistrerClasse::class, $saisie);

        $this->erreurSur('series', fn () => $this->fait(AssocierSeries::class, $niveau, []));
        $this->erreurSur('actif', fn () => $this->fait(ChangerEtatElement::class, $niveau, false));

        $this->fait(ChangerEtatElement::class, $classe, false);
        $this->fait(ChangerEtatElement::class, $niveau, false);
        $this->erreurSur('actif', fn () => $this->fait(ChangerEtatElement::class, $classe, true));
        $this->erreurSur('niveau_id', fn () => $this->fait(EnregistrerClasse::class, [...$saisie, 'code' => 'T2']));
    }

    /** RB-CFG-002 : l'année déjà ouverte garde son niveau. */
    public function test_modifier_une_classe_ne_change_pas_les_annees_ouvertes(): void
    {
        $annuelle = ClasseAnnuelle::factory()->create();
        $avant = $annuelle->niveau_id;
        $niveau = Niveau::factory()->create(['ordre' => 9]);

        $this->fait(EnregistrerClasse::class, ['niveau_id' => $niveau->id, 'code' => 'X', 'nom' => 'X'], $annuelle->classe);

        $this->assertSame($niveau->id, Classe::find($annuelle->classe_id)->niveau_id);
        $this->assertSame($avant, $annuelle->fresh()->niveau_id);
    }

    /** SEC-003 : un droit limité à un niveau ne change pas la configuration de toute l'école. */
    public function test_la_configuration_demande_un_droit_sur_tout_l_etablissement(): void
    {
        $delegue = User::factory()->create()->assignRole('administrateur_delegue');
        $niveau = Niveau::factory()->create();
        $modifier = fn () => app(ModifierIdentite::class)->executer($delegue, ['nom' => 'CS2A']);
        $this->assertThrows($modifier, AuthorizationException::class);

        app(AttribuerPermission::class)->executer($this->proviseur, $delegue, 'configuration.modifier_identite', [Cible::sur($niveau)]);
        $this->assertTrue($delegue->fresh()->can('configuration.modifier_identite'));
        $this->assertThrows($modifier, AuthorizationException::class);

        app(AttribuerPermission::class)->executer($this->proviseur, $delegue, 'configuration.modifier_identite', [Cible::etablissement()]);
        $this->assertSame('CS2A', $modifier()->nom);
    }

    public function test_chaque_operation_refuse_un_compte_sans_droit(): void
    {
        $sansDroit = User::factory()->create()->assignRole('administrateur_delegue');
        $niveau = Niveau::factory()->create();
        $notation = ParametresNotation::factory()->create();

        foreach ([
            [ModifierIdentite::class, []], [ChangerLogo::class, UploadedFile::fake()->image('a.png')], [EnregistrerBareme::class, []],
            [PreparerParametresNotation::class, []], [PreparerParametresCalcul::class, []], [ValiderParametres::class, $notation],
            [EnregistrerCycle::class, []], [EnregistrerNiveau::class, []], [EnregistrerSerie::class, []], [EnregistrerClasse::class, []],
            [EnregistrerMatiere::class, []], [AssocierSeries::class, $niveau, []], [ChangerEtatElement::class, $niveau, false],
        ] as $cas) {
            [$action, $donnees] = [$cas[0], array_slice($cas, 1)];
            $this->assertThrows(fn () => app($action)->executer($sansDroit, ...$donnees), AuthorizationException::class);
        }

        $this->assertSame(0, JournalAudit::count());
    }
}

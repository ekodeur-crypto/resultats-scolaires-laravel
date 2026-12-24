<?php

namespace Tests\Feature\Actions;

use App\Actions\Pedagogie\ChangerStatutClasse;
use App\Actions\Pedagogie\DefinirCoefficient;
use App\Actions\Pedagogie\EnseignerMatiere;
use App\Actions\Pedagogie\ModifierMatiereEnseignee;
use App\Actions\Pedagogie\OuvrirClasse;
use App\Enums\StatutClasse;
use App\Enums\StatutInscription;
use App\Models\AnneeScolaire;
use App\Models\Bareme;
use App\Models\Classe;
use App\Models\ClasseAnnuelle;
use App\Models\Inscription;
use App\Models\JournalAudit;
use App\Models\Matiere;
use App\Models\MatiereEnseignee;
use App\Models\Niveau;
use App\Models\Serie;
use App\Models\User;
use App\Support\Pedagogie\ProgrammeClasse;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Classes, matières et coefficients d'une année (F-PED-003 à 005, RB-PED-001 à 005). */
class OrganisationAnnuelleTest extends TestCase
{
    use RefreshDatabase;

    private User $proviseur;

    private AnneeScolaire $annee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-22 10:00:00');
        $this->proviseur = $this->connecter('proviseur');
        $this->annee = AnneeScolaire::factory()->courante()->create(['intitule' => '2026-2027']);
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

    public function test_ouvrir_une_classe_copie_son_niveau_et_sa_serie(): void
    {
        $classe = Classe::factory()->create(['nom' => '6e A', 'serie_id' => Serie::factory()]);
        $ouverte = $this->fait(OuvrirClasse::class, $this->annee, $classe, ['effectif_maximum' => 45]);

        $this->assertSame(['6e A', $classe->niveau_id, $classe->serie_id, 45], [$ouverte->libelle, $ouverte->niveau_id, $ouverte->serie_id, $ouverte->effectif_maximum]);
        $this->erreurSur('classe', fn () => $this->fait(OuvrirClasse::class, $this->annee, $classe));
        $this->erreurSur('classe', fn () => $this->fait(OuvrirClasse::class, $this->annee, Classe::factory()->create(['actif' => false])));
        $this->erreurSur('effectif_maximum', fn () => $this->fait(OuvrirClasse::class, $this->annee, Classe::factory()->create(), ['effectif_maximum' => 0]));
    }

    public function test_une_classe_qui_a_des_eleves_ne_se_ferme_pas(): void
    {
        $classe = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $this->annee->id]);
        $inscription = Inscription::factory()->create(['classe_annuelle_id' => $classe->id, 'annee_scolaire_id' => $this->annee->id, 'statut' => StatutInscription::EnAttenteValidation]);
        $this->erreurSur('statut', fn () => $this->fait(ChangerStatutClasse::class, $classe, StatutClasse::Fermee));

        $inscription->update(['statut' => StatutInscription::Annulee]);
        $this->fait(ChangerStatutClasse::class, $classe, StatutClasse::Fermee);
        $this->assertSame(StatutClasse::Fermee, $classe->statut);
        $this->fait(ChangerStatutClasse::class, $classe, StatutClasse::Ouverte);
        $this->assertSame(StatutClasse::Ouverte, $classe->statut);
    }

    /** RB-PED-001. */
    public function test_une_matiere_vise_un_contexte_valable_de_la_meme_annee(): void
    {
        [$matiere, $niveau, $serie] = [Matiere::factory()->create(), Niveau::factory()->create(), Serie::factory()->create()];
        $classe = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $this->annee->id]);
        $associer = fn (array $contexte) => fn () => $this->fait(EnseignerMatiere::class, $this->annee, $matiere, $contexte);

        $this->erreurSur('classe_annuelle_id', $associer([]));
        $this->erreurSur('classe_annuelle_id', $associer(['classe_annuelle_id' => ClasseAnnuelle::factory()->create()->id]));
        $this->erreurSur('classe_annuelle_id', $associer(['classe_annuelle_id' => $classe->id, 'niveau_id' => $niveau->id]));
        $this->erreurSur('serie_id', $associer(['niveau_id' => $niveau->id, 'serie_id' => $serie->id]));
        $this->erreurSur('bareme_id', $associer(['niveau_id' => $niveau->id, 'bareme_id' => Bareme::factory()->create(['actif' => false])->id]));

        $niveau->series()->attach($serie);
        $associer(['niveau_id' => $niveau->id, 'serie_id' => $serie->id])();
        $enseignee = $associer(['niveau_id' => $niveau->id])();
        $this->erreurSur('matiere', $associer(['niveau_id' => $niveau->id]));

        $this->fait(ModifierMatiereEnseignee::class, $enseignee, ['obligatoire' => false]);
        $this->assertFalse($enseignee->fresh()->obligatoire);

        $matiere->update(['actif' => false]);
        $this->erreurSur('matiere', $associer(['classe_annuelle_id' => $classe->id]));
    }

    /** RB-PED-003 : jamais nul, jamais négatif, jamais arrondi en silence. */
    #[DataProvider('coefficientsRefuses')]
    public function test_un_coefficient_incorrect_est_refuse(string $valeur): void
    {
        $matiere = MatiereEnseignee::factory()->create(['annee_scolaire_id' => $this->annee->id]);

        $this->erreurSur('valeur', fn () => $this->fait(DefinirCoefficient::class, $matiere, ['valeur' => $valeur]));
    }

    /** @return iterable<string, array{string}> */
    public static function coefficientsRefuses(): iterable
    {
        yield 'zéro' => ['0'];
        yield 'zéro décimal' => ['0,00'];
        yield 'négatif' => ['-1'];
        yield 'trois décimales' => ['1.005'];
        yield 'texte' => ['deux'];
    }

    /** RB-PED-004, RB-PED-005 : le passé garde son coefficient. */
    public function test_un_changement_ferme_l_ancien_coefficient_sans_toucher_au_passe(): void
    {
        $matiere = MatiereEnseignee::factory()->create(['annee_scolaire_id' => $this->annee->id]);
        $changer = fn (array $donnees) => fn () => $this->fait(DefinirCoefficient::class, $matiere, $donnees);

        $this->erreurSur('applicable_du', $changer(['valeur' => '2', 'applicable_du' => '2026-10-01']));
        $changer(['valeur' => '2'])();
        $this->erreurSur('applicable_du', $changer(['valeur' => '3', 'applicable_du' => '2026-12-21']));
        $this->erreurSur('applicable_du', $changer(['valeur' => '3', 'applicable_du' => '2027-07-16']));
        $changer(['valeur' => '3,5', 'applicable_du' => '2027-01-04', 'motif' => 'Conseil pédagogique'])();
        $this->erreurSur('applicable_du', $changer(['valeur' => '4', 'applicable_du' => '2027-01-03']));

        $this->assertSame(['2.00', '2.00', '3.50'], array_map(
            fn (string $jour): ?string => $matiere->coefficientAu(Carbon::parse($jour)), ['2026-09-01', '2027-01-03', '2027-01-04'],
        ));

        $changer(['valeur' => '4', 'applicable_du' => '2027-01-04'])();
        $this->assertSame(2, $matiere->coefficients()->count());
        $this->assertEquals('3.50', JournalAudit::latest('id')->first()->ancienne_valeur['valeur']);
    }

    /** RB-PED-002, MCD Q5 : classe, puis série, puis niveau. */
    public function test_le_coefficient_le_plus_precis_gagne(): void
    {
        $serie = Serie::factory()->create();
        $classe = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $this->annee->id, 'serie_id' => $serie->id]);
        $autre = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $this->annee->id, 'niveau_id' => $classe->niveau_id]);
        $matiere = Matiere::factory()->create();
        $jour = Carbon::parse('2026-12-22');
        $lu = fn (ClasseAnnuelle $c): ?string => ProgrammeClasse::coefficient($c, $matiere, $jour);
        $associer = fn (array $contexte) => MatiereEnseignee::factory()->create(['annee_scolaire_id' => $this->annee->id, 'matiere_id' => $matiere->id, 'niveau_id' => null, ...$contexte]);

        // Même matière dans une autre année : sans effet ici.
        $ailleurs = MatiereEnseignee::factory()->create(['matiere_id' => $matiere->id, 'niveau_id' => $classe->niveau_id]);
        $ailleurs->coefficients()->create(['valeur' => '9', 'applicable_du' => '2026-09-01']);
        $this->assertNull($lu($classe));

        foreach ([['1', ['niveau_id' => $classe->niveau_id]], ['2', ['serie_id' => $serie->id]],
            ['3', ['niveau_id' => $classe->niveau_id, 'serie_id' => $serie->id]]] as [$valeur, $contexte]) {
            $this->fait(DefinirCoefficient::class, $associer($contexte), ['valeur' => $valeur]);
            $this->assertSame("{$valeur}.00", $lu($classe));
        }

        $propre = $associer(['classe_annuelle_id' => $classe->id]);
        $this->assertSame('3.00', $lu($classe), 'Sans coefficient à elle, la classe garde celui de sa série.');
        $this->fait(DefinirCoefficient::class, $propre, ['valeur' => '4']);

        $this->assertSame('4.00', $lu($classe));
        $this->assertSame('1.00', $lu($autre));
        $this->assertSame([$propre->id], ProgrammeClasse::matieres($classe)->modelKeys());
    }
}

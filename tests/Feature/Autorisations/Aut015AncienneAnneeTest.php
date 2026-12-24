<?php

namespace Tests\Feature\Autorisations;

use App\Actions\Administration\Droits\AttribuerPermission;
use App\Actions\AnneesScolaires\ActiverAnnee;
use App\Actions\AnneesScolaires\AnnulerReprise;
use App\Actions\AnneesScolaires\DefinirTrimestres;
use App\Actions\AnneesScolaires\ModifierAnnee;
use App\Actions\AnneesScolaires\PreparerReprise;
use App\Actions\AnneesScolaires\ValiderReprise;
use App\Actions\Pedagogie\ChangerStatutClasse;
use App\Actions\Pedagogie\DefinirCoefficient;
use App\Actions\Pedagogie\EnseignerMatiere;
use App\Actions\Pedagogie\ModifierClasseAnnuelle;
use App\Actions\Pedagogie\ModifierMatiereEnseignee;
use App\Actions\Pedagogie\OuvrirClasse;
use App\Enums\StatutAnnee;
use App\Enums\StatutClasse;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\AssociationParentale;
use App\Models\Classe;
use App\Models\ClasseAnnuelle;
use App\Models\Coefficient;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Inscription;
use App\Models\JournalAudit;
use App\Models\Matiere;
use App\Models\MatiereEnseignee;
use App\Models\ParentEleve;
use App\Models\RepriseConfiguration;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Autorisation\Cible;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** AUT-015 : une ancienne année autorisée se consulte, sans droit de modification (F-ANN-004, RB-ANN-007). */
class Aut015AncienneAnneeTest extends TestCase
{
    use RefreshDatabase;

    private User $proviseur;

    private AnneeScolaire $ancienne;

    private ClasseAnnuelle $classe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->proviseur = $this->connecter('proviseur');
        $this->ancienne = AnneeScolaire::factory()->create(['intitule' => '2024-2025', 'statut' => StatutAnnee::Cloturee]);
        $this->classe = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $this->ancienne->id]);
        AnneeScolaire::factory()->courante()->create(['intitule' => '2026-2027']);
    }

    /** @return list<string> */
    private function visibles(User $compte): array
    {
        return Autorisation::limiter(AnneeScolaire::query(), $compte->fresh(), 'annees.consulter')->orderBy('intitule')->pluck('intitule')->all();
    }

    public function test_chacun_consulte_les_annees_qui_le_concernent(): void
    {
        [$enseignant, $eleve, $parent, $delegue, $etranger] = array_map(
            fn (string $role): User => User::factory()->create()->assignRole($role),
            ['enseignant', 'eleve', 'parent', 'administrateur_delegue', 'enseignant'],
        );
        Affectation::factory()->create(['enseignant_id' => Enseignant::factory()->create(['user_id' => $enseignant->id])->id,
            'classe_annuelle_id' => $this->classe->id, 'debut' => '2024-09-01', 'fin' => '2025-07-15']);
        $dossier = Eleve::factory()->create(['user_id' => $eleve->id]);
        Inscription::factory()->create(['eleve_id' => $dossier->id, 'classe_annuelle_id' => $this->classe->id, 'annee_scolaire_id' => $this->ancienne->id]);
        AssociationParentale::factory()->create(['eleve_id' => $dossier->id, 'parent_id' => ParentEleve::factory()->create(['user_id' => $parent->id])->id, 'statut' => 'active']);

        $this->assertSame(['2024-2025', '2026-2027'], $this->visibles($this->proviseur));

        foreach ([$enseignant, $eleve, $parent] as $compte) {
            $this->assertSame(['2024-2025'], $this->visibles($compte));
        }

        $this->assertSame([], $this->visibles($etranger));
        $this->assertSame([], $this->visibles($delegue));

        app(AttribuerPermission::class)->executer($this->proviseur, $delegue, 'annees.consulter', [Cible::sur($this->classe)]);
        $this->assertSame(['2024-2025'], $this->visibles($delegue));
    }

    public function test_une_annee_cloturee_refuse_toute_modification_meme_au_proviseur(): void
    {
        $matiere = MatiereEnseignee::factory()->create(['annee_scolaire_id' => $this->ancienne->id]);
        Coefficient::factory()->create(['matiere_enseignee_id' => $matiere->id, 'applicable_du' => '2024-09-01']);
        $reprise = RepriseConfiguration::factory()->create(['cible_id' => $this->ancienne->id]);
        $dates = ['date_debut' => '2024-09-01', 'date_fin' => '2025-07-15'];
        $operations = $this->operations($matiere, $reprise, $dates);

        foreach ($operations as [$action, $donnees]) {
            try {
                app($action)->executer($this->proviseur, ...$donnees);
                $this->fail("{$action} a modifié une année clôturée.");
            } catch (ValidationException $refus) {
                $this->assertArrayHasKey('annee', $refus->errors(), $action);
            }
        }

        $this->assertSame(0, JournalAudit::count());
    }

    /** SEC-001, SEC-002 : consulter ne donne aucun droit de modifier. */
    public function test_chaque_operation_refuse_un_compte_qui_ne_peut_que_consulter(): void
    {
        $lecteur = User::factory()->create()->assignRole('administrateur_delegue');
        app(AttribuerPermission::class)->executer($this->proviseur, $lecteur, 'annees.consulter', [Cible::etablissement()]);
        $matiere = MatiereEnseignee::factory()->create(['annee_scolaire_id' => $this->ancienne->id]);

        foreach ($this->operations($matiere, RepriseConfiguration::factory()->create(), []) as [$action, $donnees]) {
            $this->assertThrows(fn () => app($action)->executer($lecteur->fresh(), ...$donnees), AuthorizationException::class);
        }
    }

    /** @return list<array{class-string, list<mixed>}> */
    private function operations(MatiereEnseignee $matiere, RepriseConfiguration $reprise, array $dates): array
    {
        return [
            [ModifierAnnee::class, [$this->ancienne, ['intitule' => 'Autre', ...$dates]]],
            [DefinirTrimestres::class, [$this->ancienne, [$dates, $dates, $dates]]],
            [ActiverAnnee::class, [$this->ancienne]],
            [PreparerReprise::class, [AnneeScolaire::courante(), $this->ancienne, []]],
            [ValiderReprise::class, [$reprise]],
            [AnnulerReprise::class, [$reprise]],
            [OuvrirClasse::class, [$this->ancienne, Classe::factory()->create()]],
            [ModifierClasseAnnuelle::class, [$this->classe, ['libelle' => 'Autre']]],
            [ChangerStatutClasse::class, [$this->classe, StatutClasse::Fermee]],
            [EnseignerMatiere::class, [$this->ancienne, Matiere::factory()->create(), ['classe_annuelle_id' => $this->classe->id]]],
            [ModifierMatiereEnseignee::class, [$matiere, ['obligatoire' => false]]],
            [DefinirCoefficient::class, [$matiere, ['valeur' => '9']]],
        ];
    }
}

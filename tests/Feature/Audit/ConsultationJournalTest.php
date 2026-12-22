<?php

namespace Tests\Feature\Audit;

use App\Actions\Administration\Comptes\ReinitialiserAcces;
use App\Actions\Administration\Droits\AttribuerPermission;
use App\Livewire\Administration\Acces\FicheUtilisateur;
use App\Models\JournalAudit;
use App\Models\JournalConnexion;
use App\Models\Niveau;
use App\Models\User;
use App\Support\Audit\ConsultationJournal;
use App\Support\Autorisation\Cible;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Consultation des journaux (F-AUD-001, F-AUD-003, F-AUD-006, RB-AUD-003, MP-001 § 3.16). */
class ConsultationJournalTest extends TestCase
{
    use RefreshDatabase;

    private User $proviseur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->proviseur = $this->connecter('proviseur');
    }

    private function lecteur(string $role, string ...$permissions): User
    {
        $compte = User::factory()->create()->assignRole($role);

        foreach ($permissions as $permission) {
            app(AttribuerPermission::class)->executer($this->proviseur, $compte, $permission, [Cible::etablissement()]);
        }

        return $compte->fresh();
    }

    private function trace(string $operation, array $attributs = []): JournalAudit
    {
        return JournalAudit::factory()->create(['operation' => $operation, ...$attributs]);
    }

    /** @return list<string> opérations créées par trace(), sans celles des attributions de droits du test */
    private function visibles(User $lecteur, array $filtres = []): array
    {
        return ConsultationJournal::operations($lecteur, $filtres)->where('ressource', 'eleve:1')->pluck('operation')->sort()->values()->all();
    }

    public function test_chaque_partie_du_journal_demande_sa_permission(): void
    {
        foreach (['eleves.modifier', 'notes.corriger', 'permissions.attribuer', 'profils.appliquer'] as $operation) {
            $this->trace($operation);
        }

        $this->assertSame(['eleves.modifier', 'notes.corriger', 'permissions.attribuer', 'profils.appliquer'], $this->visibles($this->proviseur));
        $this->assertSame(['eleves.modifier'], $this->visibles($this->lecteur('administrateur_delegue', 'audit.consulter')));
        $this->assertSame(['notes.corriger'], $this->visibles($this->lecteur('administrateur_delegue', 'audit.consulter_notes')));
    }

    public function test_un_enseignant_ne_lit_que_ses_propres_operations(): void
    {
        $enseignant = $this->lecteur('enseignant', 'audit.consulter_ses_operations');
        $this->trace('notes.saisir', ['user_id' => $enseignant->id]);
        $this->trace('notes.corriger');
        JournalConnexion::factory()->create();
        $sienne = JournalConnexion::factory()->create(['user_id' => $enseignant->id]);

        $this->assertSame(['notes.saisir'], $this->visibles($enseignant));
        $this->assertSame([], $this->visibles($enseignant, ['auteur' => $this->proviseur->id]));
        $this->assertSame([$sienne->id], ConsultationJournal::connexions($enseignant)->pluck('id')->all());
        $this->assertSame(2, ConsultationJournal::connexions($this->proviseur)->count());
    }

    public function test_sans_droit_ou_avec_un_droit_limite_a_un_niveau_le_journal_est_ferme(): void
    {
        $limite = $this->lecteur('administrateur_delegue');
        app(AttribuerPermission::class)->executer($this->proviseur, $limite, 'audit.consulter', [Cible::sur(Niveau::factory()->create())]);

        foreach ([$limite->fresh(), $this->lecteur('administrateur_delegue'), $this->lecteur('enseignant'), $this->lecteur('eleve'), $this->lecteur('parent')] as $compte) {
            $this->assertFalse(ConsultationJournal::autorise($compte));
            $this->assertThrows(fn () => ConsultationJournal::operations($compte), AuthorizationException::class);
            $this->assertThrows(fn () => ConsultationJournal::connexions($compte), AuthorizationException::class);
        }
    }

    public function test_les_filtres_se_combinent_et_les_jours_sont_entiers(): void
    {
        $auteur = User::factory()->create();
        $this->trace('eleves.modifier', ['user_id' => $auteur->id, 'date' => '2026-12-10 23:59:59']);
        $this->trace('eleves.creer', ['date' => '2026-12-10 00:00:00']);
        $this->trace('parents.modifier', ['date' => '2026-12-11 00:00:00', 'resultat' => 'refuse']);
        $jour = ['du' => '2026-12-10', 'au' => '2026-12-10'];

        $this->assertSame(['eleves.creer', 'eleves.modifier'], $this->visibles($this->proviseur, $jour));
        $this->assertSame(['eleves.modifier'], $this->visibles($this->proviseur, $jour + ['auteur' => $auteur->id, 'module' => 'eleves']));
        $this->assertSame(['parents.modifier'], $this->visibles($this->proviseur, ['resultat' => 'refuse', 'du' => '']));
        $this->assertSame('parents.modifier', ConsultationJournal::operations($this->proviseur)->where('ressource', 'eleve:1')->first()->operation);
    }

    public function test_un_filtre_incorrect_est_refuse(): void
    {
        foreach ([['module' => '%'], ['resultat' => 'autre'], ['du' => '10/12/2026'], ['du' => '2026-12-11', 'au' => '2026-12-10']] as $filtre) {
            $this->assertThrows(fn () => ConsultationJournal::operations($this->proviseur, $filtre), ValidationException::class);
        }
    }

    /** La fiche d'un compte ne montre pas les changements de permissions à un délégué. */
    public function test_la_fiche_d_un_compte_suit_les_memes_droits(): void
    {
        $lecteur = $this->lecteur('administrateur_delegue', 'utilisateurs.consulter', 'audit.consulter');
        $cible = User::factory()->create()->assignRole('enseignant');
        $this->trace('utilisateurs.modifier', ['ressource' => "utilisateur:{$cible->id}"]);
        $this->trace('permissions.attribuer', ['ressource' => "utilisateur:{$cible->id}"]);

        $operations = fn (): array => Livewire::test(FicheUtilisateur::class, ['utilisateur' => $cible->id])->viewData('operations')->pluck('operation')->sort()->values()->all();

        $this->assertSame(['permissions.attribuer', 'utilisateurs.modifier'], $operations());
        $this->actingAs($lecteur);
        $this->assertSame(['utilisateurs.modifier'], $operations());
    }

    public function test_reinitialiser_un_acces_est_un_evenement_de_securite(): void
    {
        $compte = User::factory()->create();
        app(ReinitialiserAcces::class)->executer($this->proviseur, $compte);

        $this->assertDatabaseHas('journaux_connexions', ['user_id' => $compte->id, 'evenement' => 'mot_de_passe_reinitialise']);
    }

    /** RB-AUD-003 : même une requête en masse ne modifie ni n'efface une trace. */
    #[DataProvider('ecrituresInterdites')]
    public function test_un_journal_ne_se_modifie_pas_en_masse(Closure $ecriture): void
    {
        $this->trace('eleves.modifier');
        JournalConnexion::factory()->create();

        foreach ([JournalAudit::class, JournalConnexion::class] as $journal) {
            $this->assertThrows(fn () => $ecriture($journal::query()), LogicException::class);
            $this->assertSame(1, $journal::count());
        }
    }

    /** @return iterable<string, array{Closure}> */
    public static function ecrituresInterdites(): iterable
    {
        yield 'modifier' => [fn ($q) => $q->update(['date' => now()])];
        yield 'effacer' => [fn ($q) => $q->delete()];
        yield 'vider' => [fn ($q) => $q->truncate()];
        yield 'remplacer' => [fn ($q) => $q->upsert([['id' => 1]], ['id'])];
    }
}

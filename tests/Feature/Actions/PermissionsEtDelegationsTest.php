<?php

namespace Tests\Feature\Actions;

use App\Actions\Administration\Droits\AttribuerPermission;
use App\Actions\Administration\Droits\DeleguerPermissions;
use App\Actions\Administration\Droits\RetirerPermission;
use App\Actions\Administration\Droits\RevoquerDelegation;
use App\Enums\StatutCompte;
use App\Models\ClasseAnnuelle;
use App\Models\JournalAudit;
use App\Models\Niveau;
use App\Models\User;
use App\Support\Autorisation\Cible;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Permissions complémentaires et délégations (F-ADM-004, F-AUD-006, MP-001 § 4.3, SEC-008, AUT-008, AUT-011). */
class PermissionsEtDelegationsTest extends TestCase
{
    use RefreshDatabase;

    private User $proviseur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->proviseur = $this->connecter('proviseur');
    }

    private function agent(string $role = 'administrateur_delegue'): User
    {
        return User::factory()->create()->assignRole($role);
    }

    private function attribuer(User $auteur, User $compte, string $permission, Cible $cible, ?CarbonInterface $fin = null): void
    {
        app(AttribuerPermission::class)->executer($auteur, $compte, $permission, [$cible], $fin);
    }

    /** @param  list<string>  $permissions */
    private function deleguer(User $auteur, User $compte, array $permissions, Cible $cible, ?CarbonInterface $debut = null, ?CarbonInterface $fin = null)
    {
        return app(DeleguerPermissions::class)->executer($auteur, $compte, $permissions, [$cible], 'Absence', $debut, $fin);
    }

    private function refuse(string $exception, Closure $operation): void
    {
        try {
            $operation();
        } catch (AuthorizationException|ValidationException $refus) {
            $this->assertInstanceOf($exception, $refus);

            return;
        }

        $this->fail('L’opération aurait dû être refusée.');
    }

    public function test_une_permission_complementaire_vaut_dans_son_perimetre_puis_se_retire(): void
    {
        [$classe, $autre] = ClasseAnnuelle::factory()->count(2)->create();
        $compte = $this->agent();

        $this->attribuer($this->proviseur, $compte, 'notes.valider', Cible::sur($classe));
        $this->assertTrue($compte->fresh()->can('notes.valider', $classe));
        $this->assertFalse($compte->fresh()->can('notes.valider', $autre));

        app(RetirerPermission::class)->executer($this->proviseur, $compte, 'notes.valider', 'Fin de mission');
        $this->assertFalse($compte->fresh()->can('notes.valider'));
        $this->assertNotNull($compte->perimetres()->sole()->revoque_le);

        $this->assertDatabaseHas('journaux_audit', ['operation' => 'permissions.attribuer', 'user_id' => $this->proviseur->id]);
        $this->assertDatabaseHas('journaux_audit', ['operation' => 'permissions.retirer', 'motif' => 'Fin de mission']);

        // Rendre la permission ailleurs ne rouvre pas l'ancien périmètre.
        $this->attribuer($this->proviseur, $compte, 'notes.valider', Cible::sur($autre));
        $this->assertFalse($compte->fresh()->can('notes.valider', $classe));
    }

    public function test_un_perimetre_identique_n_est_pas_enregistre_deux_fois_mais_peut_etre_prolonge(): void
    {
        $compte = $this->agent();
        $this->attribuer($this->proviseur, $compte, 'notes.valider', Cible::etablissement(), today()->addWeek());
        $this->attribuer($this->proviseur, $compte, 'notes.valider', Cible::etablissement(), today()->addWeek());
        $this->assertSame(1, $compte->perimetres()->count());

        $this->attribuer($this->proviseur, $compte, 'notes.valider', Cible::etablissement());
        $this->travel(2)->weeks();
        $this->assertTrue($compte->fresh()->can('notes.valider', ClasseAnnuelle::factory()->create()));
    }

    /** AUT-011 : sans le droit d'attribuer, rien ne change. */
    public function test_sans_le_droit_d_attribuer_aucune_permission_ne_change(): void
    {
        $compte = $this->agent();

        foreach (['administrateur_delegue', 'enseignant', 'eleve', 'parent'] as $role) {
            $auteur = $this->agent($role);
            $this->refuse(AuthorizationException::class, fn () => $this->attribuer($auteur, $compte, 'eleves.consulter', Cible::etablissement()));
            $this->refuse(AuthorizationException::class, fn () => $this->deleguer($auteur, $compte, ['eleves.consulter'], Cible::etablissement()));
        }

        $this->assertSame(0, $compte->fresh()->permissions()->count());
        $this->assertSame(0, JournalAudit::count());
    }

    public function test_personne_ne_change_ses_propres_droits(): void
    {
        $this->refuse(AuthorizationException::class, fn () => $this->attribuer($this->proviseur, $this->proviseur, 'notes.valider', Cible::etablissement()));
        $this->refuse(AuthorizationException::class, fn () => $this->deleguer($this->proviseur, $this->proviseur, ['notes.valider'], Cible::etablissement()));
    }

    /** RB-ADM-003 : un délégué ne donne que ce qu'il a, dans son périmètre et pas plus longtemps. */
    public function test_on_ne_transmet_que_ses_droits_son_perimetre_et_sa_duree(): void
    {
        $niveau = Niveau::factory()->create();
        $classe = ClasseAnnuelle::factory()->create(['niveau_id' => $niveau->id]);
        $ailleurs = ClasseAnnuelle::factory()->create();
        $fin = today()->addMonth();
        [$auteur, $compte] = [$this->agent(), $this->agent()];
        $this->attribuer($this->proviseur, $auteur, 'permissions.attribuer', Cible::etablissement());
        $this->attribuer($this->proviseur, $auteur, 'notes.valider', Cible::sur($niveau), $fin);

        $this->attribuer($auteur, $compte, 'notes.valider', Cible::sur($classe), $fin);
        $this->assertTrue($compte->fresh()->can('notes.valider', $classe));

        foreach ([
            ['notes.valider', Cible::sur($ailleurs), $fin],
            ['notes.valider', Cible::etablissement(), $fin],
            ['notes.valider', Cible::sur($classe), null],
            ['notes.valider', Cible::sur($classe), $fin->copy()->addDay()],
            ['utilisateurs.creer_enseignant', Cible::sur($classe), $fin],
        ] as [$permission, $cible, $jusqua]) {
            $this->refuse(AuthorizationException::class, fn () => $this->attribuer($auteur, $compte, $permission, $cible, $jusqua));
        }
    }

    /** MCD Q3 : pas de redélégation, ni des droits reçus, ni du droit de déléguer lui-même. */
    public function test_un_droit_recu_par_delegation_ne_se_transmet_pas(): void
    {
        [$auteur, $compte] = [$this->agent(), $this->agent()];
        $this->deleguer($this->proviseur, $auteur, ['notes.valider', 'permissions.deleguer', 'permissions.attribuer'], Cible::etablissement());
        $this->assertTrue($auteur->fresh()->can('permissions.deleguer'));

        $this->refuse(AuthorizationException::class, fn () => $this->deleguer($auteur, $compte, ['notes.valider'], Cible::etablissement()));
        $this->refuse(AuthorizationException::class, fn () => $this->attribuer($auteur, $compte, 'notes.valider', Cible::etablissement()));

        $this->attribuer($this->proviseur, $auteur, 'permissions.deleguer', Cible::etablissement());
        $this->refuse(AuthorizationException::class, fn () => $this->deleguer($auteur, $compte, ['notes.valider'], Cible::etablissement()));
    }

    /** MP-001 § 2.3 : « N » et « P » (ses propres données) ne s'accordent pas, même par le proviseur. */
    public function test_une_permission_fermee_au_profil_du_destinataire_est_refusee(): void
    {
        foreach ([['administrateur_delegue', 'utilisateurs.creer_administrateur'], ['administrateur_delegue', 'annees.cloturer'], ['enseignant', 'notes.valider'], ['eleve', 'eleves.consulter'], ['parent', 'eleves.consulter']] as [$role, $permission]) {
            $compte = $this->agent($role);
            $this->refuse(ValidationException::class, fn () => $this->attribuer($this->proviseur, $compte, $permission, Cible::etablissement()));
            $this->refuse(ValidationException::class, fn () => $this->deleguer($this->proviseur, $compte, [$permission], Cible::etablissement()));
        }
    }

    public function test_le_compte_le_perimetre_et_les_dates_sont_controles(): void
    {
        $compte = $this->agent();
        $coupe = $this->agent();
        $coupe->forceFill(['statut' => StatutCompte::Desactive])->save();

        $this->refuse(ValidationException::class, fn () => $this->attribuer($this->proviseur, $coupe, 'notes.valider', Cible::etablissement()));
        $this->refuse(ValidationException::class, fn () => app(AttribuerPermission::class)->executer($this->proviseur, $compte, 'notes.valider', []));
        $this->refuse(ValidationException::class, fn () => app(DeleguerPermissions::class)->executer($this->proviseur, $compte, ['notes.valider'], [Cible::etablissement()], ' '));
        $this->refuse(ValidationException::class, fn () => $this->deleguer($this->proviseur, $compte, [], Cible::etablissement()));
        $this->refuse(ValidationException::class, fn () => $this->deleguer($this->proviseur, $compte, ['notes.valider'], Cible::etablissement(), today()->subDay()));
        $this->refuse(ValidationException::class, fn () => $this->deleguer($this->proviseur, $compte, ['notes.valider'], Cible::etablissement(), now()->addDays(3), now()->addDays(2)));
    }

    /** AUT-008, SEC-008 : la délégation vaut dans son périmètre et entre ses deux dates seulement. */
    public function test_une_delegation_commence_et_s_arrete_toute_seule(): void
    {
        [$classe, $autre] = ClasseAnnuelle::factory()->count(2)->create();
        $compte = $this->agent();
        $this->deleguer($this->proviseur, $compte, ['notes.valider'], Cible::sur($classe), now()->addDays(2), now()->addDays(5));
        $this->assertFalse($compte->fresh()->can('notes.valider', $classe));

        $this->travel(3)->days();
        $this->assertTrue($compte->fresh()->can('notes.valider', $classe));
        $this->assertFalse($compte->fresh()->can('notes.valider', $autre));

        $this->travel(3)->days();
        $this->assertFalse($compte->fresh()->can('notes.valider', $classe));
    }

    public function test_revoquer_arrete_la_delegation_tout_de_suite_et_une_seule_fois(): void
    {
        $compte = $this->agent();
        $delegation = $this->deleguer($this->proviseur, $compte, ['notes.valider'], Cible::etablissement());

        $this->refuse(AuthorizationException::class, fn () => app(RevoquerDelegation::class)->executer($compte, $delegation, 'Non'));
        $this->refuse(ValidationException::class, fn () => app(RevoquerDelegation::class)->executer($this->proviseur, $delegation, ' '));

        app(RevoquerDelegation::class)->executer($this->proviseur, $delegation, 'Retour');
        $this->assertFalse($compte->fresh()->can('notes.valider'));
        $this->assertDatabaseHas('journaux_audit', ['operation' => 'permissions.revoquer_delegation', 'motif' => 'Retour']);

        $this->refuse(ValidationException::class, fn () => app(RevoquerDelegation::class)->executer($this->proviseur, $delegation, 'Encore'));
    }
}

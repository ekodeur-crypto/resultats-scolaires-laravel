<?php

namespace Tests\Feature\Actions;

use App\Actions\Administration\Profils\AppliquerDroitsProfil;
use App\Actions\Administration\Profils\AttribuerProfil;
use App\Actions\Administration\Profils\ChangerEtatProfil;
use App\Actions\Administration\Profils\CreerProfil;
use App\Actions\Administration\Profils\DupliquerProfil;
use App\Actions\Administration\Profils\ModifierProfil;
use App\Actions\Administration\Profils\PreparerDroitsProfil;
use App\Actions\Administration\Profils\RetirerProfil;
use App\Enums\StatutVersion;
use App\Models\ClasseAnnuelle;
use App\Models\JournalAudit;
use App\Models\ProfilAdministratif;
use App\Models\User;
use App\Support\Autorisation\Cible;
use App\Support\Autorisation\Espaces;
use Database\Seeders\ProfilsModelesSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Profils administratifs (F-ADM-003, RB-ADM-005, MP-001 § 4, REC-002). */
class ProfilsTest extends TestCase
{
    use RefreshDatabase;

    private User $proviseur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->proviseur = $this->connecter('proviseur');
    }

    /** @param  list<string>  $permissions */
    private function profilApplique(array $permissions, string $nom = 'Censeur'): ProfilAdministratif
    {
        $profil = app(CreerProfil::class)->executer($this->proviseur, $nom, null, $permissions);
        app(AppliquerDroitsProfil::class)->executer($this->proviseur, $profil->versions()->first());

        return $profil;
    }

    private function agent(string ...$roles): User
    {
        return User::factory()->create()->assignRole($roles === [] ? ['administrateur_delegue'] : $roles);
    }

    private function attribuer(User $auteur, User $compte, ProfilAdministratif $profil, Cible ...$cibles): void
    {
        app(AttribuerProfil::class)->executer($auteur, $compte, $profil, array_values($cibles));
    }

    /** REC-002 : les permissions du profil s'appliquent, dans le périmètre donné et pas au-delà. */
    public function test_un_profil_cree_applique_et_attribue_donne_ses_droits_dans_son_perimetre(): void
    {
        [$classe, $autre] = ClasseAnnuelle::factory()->count(2)->create();
        $profil = $this->profilApplique(['notes.valider', 'enseignants.consulter']);
        $compte = $this->agent('enseignant');
        $this->assertFalse($compte->fresh()->can('notes.valider'));

        $this->attribuer($this->proviseur, $compte, $profil, Cible::sur($classe));

        $this->assertTrue($compte->fresh()->can('notes.valider', $classe));
        $this->assertFalse($compte->fresh()->can('notes.valider', $autre));
        $this->assertTrue(Espaces::autorise($compte->fresh(), 'administration'));
        $this->assertStringContainsString('Censeur', Espaces::profils($compte->fresh()));
        $this->assertDatabaseHas('journaux_audit', ['operation' => 'profils.attribuer', 'ressource' => "utilisateur:{$compte->id}", 'user_id' => $this->proviseur->id]);
    }

    /** RB-ADM-005 : préparer ne change rien, seule l'application change les droits. */
    public function test_modifier_les_droits_ne_change_rien_avant_l_application(): void
    {
        $profil = $this->profilApplique(['notes.valider']);
        $compte = $this->agent();
        $this->attribuer($this->proviseur, $compte, $profil, Cible::etablissement());

        $version = app(PreparerDroitsProfil::class)->executer($this->proviseur, $profil, ['utilisateurs.creer_enseignant'], 'Nouvelle organisation');
        $this->assertSame(2, $version->numero);
        $this->assertTrue($compte->fresh()->can('notes.valider'));
        $this->assertFalse($compte->fresh()->can('utilisateurs.creer_enseignant'));

        app(AppliquerDroitsProfil::class)->executer($this->proviseur, $version);
        $this->assertFalse($compte->fresh()->can('notes.valider'));
        $this->assertTrue($compte->fresh()->can('utilisateurs.creer_enseignant'));
        $this->assertSame([StatutVersion::Remplacee, StatutVersion::Appliquee], $profil->versions()->orderBy('numero')->get()->pluck('statut')->all());

        $trace = JournalAudit::query()->where('operation', 'profils.appliquer')->latest('id')->first();
        $this->assertSame(['notes.valider'], $trace->ancienne_valeur['permissions']);
        $this->assertSame(['utilisateurs.creer_enseignant'], $trace->nouvelle_valeur['permissions']);
        $this->assertSame(1, $trace->nouvelle_valeur['comptes']);
    }

    public function test_un_seul_brouillon_par_profil_et_une_version_ne_s_applique_qu_une_fois(): void
    {
        $profil = app(CreerProfil::class)->executer($this->proviseur, 'Censeur', null, ['notes.valider']);
        $version = app(PreparerDroitsProfil::class)->executer($this->proviseur, $profil, ['notes.controler']);
        $this->assertSame(1, $version->numero);
        $this->assertSame(['notes.controler'], $version->permissions()->pluck('name')->all());

        app(AppliquerDroitsProfil::class)->executer($this->proviseur, $version);
        $this->expectException(ValidationException::class);
        app(AppliquerDroitsProfil::class)->executer($this->proviseur, $version);
    }

    public function test_dupliquer_copie_les_droits_sans_lier_les_deux_profils(): void
    {
        $modele = $this->profilApplique(['notes.valider']);
        $copie = app(DupliquerProfil::class)->executer($this->proviseur, $modele, 'Censeur adjoint');

        app(PreparerDroitsProfil::class)->executer($this->proviseur, $copie, ['notes.controler']);

        $this->assertNotSame($modele->role_id, $copie->role_id);
        $this->assertSame(['notes.valider'], $modele->versionAppliquee()->first()->permissions()->pluck('name')->all());
        $this->assertNull($copie->versionAppliquee()->first());
    }

    public function test_un_profil_desactive_coupe_les_droits_puis_les_rend(): void
    {
        $profil = $this->profilApplique(['notes.valider']);
        $compte = $this->agent();
        $this->attribuer($this->proviseur, $compte, $profil, Cible::etablissement());

        app(ChangerEtatProfil::class)->executer($this->proviseur, $profil, false, 'Vacance');
        $this->assertFalse($compte->fresh()->can('notes.valider'));

        app(ChangerEtatProfil::class)->executer($this->proviseur, $profil, true);
        $this->assertTrue($compte->fresh()->can('notes.valider'));
        $this->assertDatabaseHas('journaux_audit', ['operation' => 'profils.desactiver', 'motif' => 'Vacance']);
    }

    public function test_retirer_un_profil_ferme_ses_perimetres_sans_les_effacer(): void
    {
        $profil = $this->profilApplique(['notes.valider']);
        $compte = $this->agent();
        $this->attribuer($this->proviseur, $compte, $profil, Cible::etablissement());

        app(RetirerProfil::class)->executer($this->proviseur, $compte, $profil);

        $this->assertFalse($compte->fresh()->can('notes.valider'));
        $this->assertNotNull($compte->perimetres()->sole()->revoque_le);
        $this->assertDatabaseHas('journaux_audit', ['operation' => 'profils.retirer']);
    }

    /** MP-001 § 3.1 : créer et modifier un profil sont réservés au proviseur. */
    public function test_un_delegue_ne_gere_pas_les_profils(): void
    {
        $profil = $this->profilApplique(['notes.valider']);
        $delegue = $this->agent();
        $refus = 0;

        foreach ([
            fn () => app(CreerProfil::class)->executer($delegue, 'Autre', null, ['notes.valider']),
            fn () => app(DupliquerProfil::class)->executer($delegue, $profil, 'Autre'),
            fn () => app(ModifierProfil::class)->executer($delegue, $profil, 'Autre', null),
            fn () => app(PreparerDroitsProfil::class)->executer($delegue, $profil, ['notes.valider']),
            fn () => app(AppliquerDroitsProfil::class)->executer($delegue, $profil->versions()->first()),
            fn () => app(ChangerEtatProfil::class)->executer($delegue, $profil, false),
        ] as $operation) {
            try {
                $operation();
            } catch (AuthorizationException) {
                $refus++;
            }
        }

        $this->assertSame(6, $refus);
        $this->assertSame('Censeur', $profil->fresh()->nom);
    }

    /** AUT-009 : donner un profil à un enseignant ferait de lui un administrateur. */
    public function test_un_delegue_ne_cree_pas_un_administrateur_en_attribuant_un_profil(): void
    {
        $profil = $this->profilApplique(['notes.valider']);
        $gestion = $this->profilApplique(['notes.valider', 'permissions.attribuer'], 'Gestion');
        $delegue = $this->agent();
        $this->attribuer($this->proviseur, $delegue, $gestion, Cible::etablissement());

        $collegue = $this->agent();
        $this->attribuer($delegue, $collegue, $profil, Cible::etablissement());
        $this->assertTrue($collegue->fresh()->can('notes.valider'));

        $this->expectException(AuthorizationException::class);
        $this->attribuer($delegue, $this->agent('enseignant'), $profil, Cible::etablissement());
    }

    public function test_un_eleve_ou_un_profil_non_applique_est_refuse(): void
    {
        $applique = $this->profilApplique(['notes.valider']);
        $brouillon = app(CreerProfil::class)->executer($this->proviseur, 'Brouillon', null, ['notes.valider']);
        $refus = 0;

        foreach ([[$this->agent('eleve'), $applique], [$this->agent('parent'), $applique], [$this->agent(), $brouillon]] as [$compte, $profil]) {
            try {
                $this->attribuer($this->proviseur, $compte, $profil, Cible::etablissement());
            } catch (ValidationException) {
                $refus++;
            }
            $this->assertFalse($compte->fresh()->hasRole($profil->role));
        }

        $this->assertSame(3, $refus);
    }

    #[DataProvider('profilsRefuses')]
    public function test_un_nom_ou_des_droits_incorrects_sont_refuses(string $nom, array $permissions): void
    {
        $this->profilApplique(['notes.valider'], 'Secrétaire');

        $this->expectException(ValidationException::class);
        app(CreerProfil::class)->executer($this->proviseur, $nom, null, $permissions);
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function profilsRefuses(): iterable
    {
        yield 'nom vide' => [' ', ['notes.valider']];
        yield 'nom déjà pris, à un accent près' => ['secretaire', ['notes.valider']];
        yield 'nom d’un profil de référence' => ['proviseur', ['notes.valider']];
        yield 'aucune permission' => ['Censeur', []];
        yield 'permission inconnue' => ['Censeur', ['notes.inventer']];
        yield 'permission réservée au proviseur' => ['Censeur', ['utilisateurs.creer_administrateur']];
    }

    public function test_renommer_un_profil_garde_ses_droits_et_son_ancien_nom(): void
    {
        $profil = $this->profilApplique(['notes.valider']);
        app(ModifierProfil::class)->executer($this->proviseur, $profil, 'Censeur principal', 'Suivi');

        $this->assertSame(['notes.valider'], $profil->role->fresh()->permissions->pluck('name')->all());
        $this->assertSame('Censeur', JournalAudit::firstWhere('operation', 'profils.modifier')->ancienne_valeur['nom']);
    }

    /** D10 : les modèles existent, mais ne donnent rien avant le choix du proviseur. */
    public function test_les_six_modeles_sont_poses_une_seule_fois_et_sans_droit(): void
    {
        $this->seed(ProfilsModelesSeeder::class);
        ProfilAdministratif::firstWhere('nom', 'Censeur')->update(['nom' => 'Censorat']);
        $this->seed(ProfilsModelesSeeder::class);

        $this->assertSame(6, ProfilAdministratif::count());
        $this->assertSame(0, Role::query()->where('name', 'like', 'profil-%')->whereHas('permissions')->count());
    }
}

<?php

namespace Tests\Feature\Modele;

use App\Models\User;
use App\Support\Autorisation\MatricePermissions;
use Database\Seeders\RolesEtPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Rôles de référence et permissions tirés de MP-001 § 3. */
class RolesEtPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesEtPermissionsSeeder::class);
    }

    private function compte(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    public function test_chaque_role_recoit_ses_droits_d_office_et_rien_de_plus(): void
    {
        foreach (MatricePermissions::PROFILS as $profil) {
            $this->assertEqualsCanonicalizing(
                MatricePermissions::accordeesA($profil),
                Role::findByName($profil)->permissions->pluck('name')->all(),
            );
        }
    }

    public function test_les_droits_sensibles_suivent_la_matrice(): void
    {
        $this->assertTrue($this->compte('proviseur')->can('annees.cloturer'));
        $this->assertTrue($this->compte('enseignant')->can('notes.saisir'));
        $this->assertFalse($this->compte('enseignant')->can('publications.publier'));
        $this->assertFalse($this->compte('administrateur_delegue')->can('utilisateurs.creer_administrateur'));
        $this->assertFalse($this->compte('administrateur_delegue')->can('notes.valider'));
        $this->assertTrue($this->compte('parent')->can('notes.consulter_enfants'));
        $this->assertFalse($this->compte('eleve')->can('notes.consulter'));
    }

    /** RB-ADM-005 : relancer le seeder ne rend pas un droit retiré. */
    public function test_relancer_le_seeder_ne_change_pas_les_droits_deja_regles(): void
    {
        $nombre = Permission::count();
        Role::findByName('enseignant')->revokePermissionTo('notes.saisir');

        $this->seed(RolesEtPermissionsSeeder::class);

        $this->assertSame($nombre, Permission::count());
        $this->assertFalse(Role::findByName('enseignant')->hasPermissionTo('notes.saisir'));
    }
}

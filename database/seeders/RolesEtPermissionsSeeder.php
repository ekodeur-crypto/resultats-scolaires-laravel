<?php

namespace Database\Seeders;

use App\Support\Autorisation\MatricePermissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permissions et rôles de référence (MP-001 § 3). Peut être relancé : seules les permissions ou les
 * rôles nouvellement créés reçoivent des droits, un droit retiré depuis n'est pas rendu (RB-ADM-005).
 */
class RolesEtPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $registre = app(PermissionRegistrar::class);
        $registre->forgetCachedPermissions();

        DB::transaction(function (): void {
            $nouvelles = [];

            foreach (MatricePermissions::descriptions() as $nom => $description) {
                $permission = Permission::query()->firstOrNew(['name' => $nom, 'guard_name' => 'web']);

                if (! $permission->exists) {
                    $nouvelles[] = $nom;
                }

                $permission->forceFill(['description' => $description])->save();
            }

            foreach (MatricePermissions::PROFILS as $profil) {
                $role = Role::query()->firstOrCreate(['name' => $profil, 'guard_name' => 'web']);
                $accordees = MatricePermissions::accordeesA($profil);

                $role->permissions()->syncWithoutDetaching(
                    Permission::query()
                        ->where('guard_name', 'web')
                        ->whereIn('name', $role->wasRecentlyCreated ? $accordees : array_intersect($accordees, $nouvelles))
                        ->pluck('id'),
                );
            }
        });

        $registre->forgetCachedPermissions();
    }
}

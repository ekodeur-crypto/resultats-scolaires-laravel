<?php

use App\Support\Autorisation\MatricePermissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Donne aux enseignants déjà en base les consultations accordées par la décision 0009. Le seeder ne le fait
 * pas : il ne touche pas aux droits d'un rôle existant (RB-ADM-005). Sur une base neuve, rien à faire ici.
 */
return new class extends Migration
{
    public function up(): void
    {
        $role = DB::table('roles')->where(['name' => 'enseignant', 'guard_name' => 'web'])->value('id');

        if ($role === null) {
            return;
        }

        DB::table('permissions')->where('guard_name', 'web')
            ->whereIn('name', MatricePermissions::CONSULTATIONS_ENSEIGNANT)->pluck('id')
            ->each(fn (int $permission) => DB::table('role_has_permissions')->insertOrIgnore([
                'permission_id' => $permission,
                'role_id' => $role,
            ]));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** Sans retour : on ne sait plus distinguer ces droits de ceux accordés à la main. */
    public function down(): void {}
};

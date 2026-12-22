<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\RolesEtPermissionsSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    /** Connecte un nouveau compte portant ces rôles, avec leurs droits d'office (MP-001). Demande RefreshDatabase. */
    protected function connecter(string ...$roles): User
    {
        if (Role::query()->doesntExist()) {
            $this->seed(RolesEtPermissionsSeeder::class);
        }

        $compte = User::factory()->create();

        foreach ($roles as $role) {
            $compte->assignRole(Role::findOrCreate($role, 'web'));
        }

        $this->actingAs($compte);

        return $compte;
    }
}

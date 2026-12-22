<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    /** Connecte un nouveau compte portant ces rôles. Demande RefreshDatabase. */
    protected function connecter(string ...$roles): User
    {
        $compte = User::factory()->create();

        foreach ($roles as $role) {
            $compte->assignRole(Role::findOrCreate($role, 'web'));
        }

        $this->actingAs($compte);

        return $compte;
    }
}

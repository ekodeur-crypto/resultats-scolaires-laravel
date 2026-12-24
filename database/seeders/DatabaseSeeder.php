<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolesEtPermissionsSeeder::class, ProfilsModelesSeeder::class, TypesExamensSeeder::class, ReglesCalculSeeder::class, NotificationsSeeder::class, StatistiquesSeeder::class, ModeleBulletinSeeder::class, ComptesDemoSeeder::class]);
    }
}

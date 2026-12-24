<?php

namespace Database\Seeders;

use App\Models\ReglageStatistiques;
use Illuminate\Database\Seeder;

/** Tranches de départ, sans seuil de réussite : l'école choisit le sien (décision 0016, V6). */
class StatistiquesSeeder extends Seeder
{
    public function run(): void
    {
        if (ReglageStatistiques::query()->doesntExist()) {
            ReglageStatistiques::query()->create(['version' => 1, 'base' => '20', 'tranches' => ['0', '5', '10', '15', '20'], 'est_courante' => true, 'validee_le' => now()]);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Comptes de démonstration, un par espace. Jamais hors d'un poste de développement. */
class ComptesDemoSeeder extends Seeder
{
    private const COMPTES = [
        'proviseur' => ['Marie D.', ['proviseur', 'enseignant']],
        'delegue' => ['Esso T.', ['administrateur_delegue']],
        'enseignant' => ['Komi A.', ['enseignant']],
        'eleve' => ['Kofi Agbeko', ['eleve']],
        'parent' => ['Agbeko Mensah', ['parent']],
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        foreach (self::COMPTES as $identifiant => [$nom, $roles]) {
            User::query()
                ->firstOrCreate(['identifiant' => $identifiant], ['name' => $nom, 'password' => 'password'])
                ->syncRoles($roles);
        }
    }
}

<?php

namespace Database\Factories;

use App\Enums\StatutInscription;
use App\Enums\TypeInscription;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Eleve;
use App\Models\Inscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Inscription> */
class InscriptionFactory extends Factory
{
    protected $model = Inscription::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'eleve_id' => Eleve::factory(),
            'classe_annuelle_id' => ClasseAnnuelle::factory(),
            'annee_scolaire_id' => fn (array $a) => ClasseAnnuelle::find($a['classe_annuelle_id'])?->annee_scolaire_id ?? AnneeScolaire::factory(),
            'type' => TypeInscription::PremiereInscription,
            'statut' => StatutInscription::EnPreparation,
            'date_inscription' => today(),
            'date_effet' => today(),
        ];
    }

    public function validee(): static
    {
        return $this->state(fn (): array => ['statut' => StatutInscription::Validee, 'validee_le' => now()]);
    }

    public function annulee(): static
    {
        return $this->state(fn (): array => ['statut' => StatutInscription::Annulee]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\LienParental;
use App\Enums\StatutAssociation;
use App\Models\AssociationParentale;
use App\Models\Eleve;
use App\Models\ParentEleve;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AssociationParentale> */
class AssociationParentaleFactory extends Factory
{
    protected $model = AssociationParentale::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'parent_id' => ParentEleve::factory(),
            'eleve_id' => Eleve::factory(),
            'lien' => LienParental::Mere,
            'statut' => StatutAssociation::Active,
            'debut' => today(),
        ];
    }

    public function retiree(): static
    {
        return $this->state(fn (): array => ['statut' => StatutAssociation::Retiree, 'fin' => today(), 'motif_fin' => 'Erreur de dossier']);
    }
}

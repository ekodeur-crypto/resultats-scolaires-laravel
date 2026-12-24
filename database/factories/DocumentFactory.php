<?php

namespace Database\Factories;

use App\Enums\TypeDocument;
use App\Models\Document;
use App\Models\Resultat;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Document> */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => TypeDocument::Releve,
            'resultat_id' => Resultat::factory(),
            'inscription_id' => fn (array $a) => Resultat::find($a['resultat_id'])->inscription_id,
            'periode_id' => fn (array $a) => Resultat::find($a['resultat_id'])->calcul->periode_id,
            'version' => 1,
            'contenu' => '{}',
            'empreinte' => hash('sha256', '{}'),
            'genere_par_id' => User::factory(),
            'genere_le' => now(),
        ];
    }
}

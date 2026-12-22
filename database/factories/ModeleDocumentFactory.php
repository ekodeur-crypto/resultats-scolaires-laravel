<?php

namespace Database\Factories;

use App\Enums\TypeDocument;
use App\Models\ModeleDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ModeleDocument> */
class ModeleDocumentFactory extends Factory
{
    protected $model = ModeleDocument::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => TypeDocument::Bulletin,
            'intitule' => 'Bulletin de notes',
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\ResultatOperation;
use App\Models\JournalAudit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<JournalAudit> */
class JournalAuditFactory extends Factory
{
    protected $model = JournalAudit::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'date' => now(),
            'operation' => 'eleves.modifier',
            'ressource' => 'eleve:1',
            'resultat' => ResultatOperation::Reussi,
        ];
    }
}

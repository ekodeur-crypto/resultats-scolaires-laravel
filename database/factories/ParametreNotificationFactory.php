<?php

namespace Database\Factories;

use App\Enums\Canal;
use App\Enums\Declencheur;
use App\Enums\Destinataire;
use App\Models\ParametreNotification;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ParametreNotification> */
class ParametreNotificationFactory extends Factory
{
    protected $model = ParametreNotification::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'declencheur' => Declencheur::PublicationResultat,
            'destinataire' => Destinataire::Parent,
            'canal' => Canal::Interne,
        ];
    }
}

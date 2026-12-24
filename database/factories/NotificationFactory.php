<?php

namespace Database\Factories;

use App\Enums\Canal;
use App\Enums\Declencheur;
use App\Enums\EtatEnvoi;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Notification> */
class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'destinataire_id' => User::factory(),
            'declencheur' => Declencheur::PublicationResultat,
            'canal' => Canal::Interne,
            'titre' => 'Résultats publiés',
            'texte' => 'Des résultats sont disponibles.',
            'etat' => EtatEnvoi::Envoyee,
            'envoyee_le' => now(),
        ];
    }
}

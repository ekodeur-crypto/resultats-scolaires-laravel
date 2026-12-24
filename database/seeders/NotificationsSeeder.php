<?php

namespace Database\Seeders;

use App\Enums\Canal;
use App\Enums\Declencheur;
use App\Enums\Destinataire;
use App\Models\ParametreNotification;
use Illuminate\Database\Seeder;

/** Réglages de départ (décision 0015, U6). Relancer ce seeder ne change pas les choix de l'école. */
class NotificationsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([Declencheur::PublicationResultat, Declencheur::ResultatModifie, Declencheur::ResultatSuspendu] as $evenement) {
            foreach (Destinataire::cases() as $destinataire) {
                ParametreNotification::query()->firstOrCreate(['declencheur' => $evenement, 'destinataire' => $destinataire, 'canal' => Canal::Interne], ['actif' => true]);
            }
        }
    }
}

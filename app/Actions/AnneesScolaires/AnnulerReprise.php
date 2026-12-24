<?php

namespace App\Actions\AnneesScolaires;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Enums\StatutReprise;
use App\Models\RepriseConfiguration;
use App\Models\User;
use App\Support\Autorisation\Autorisation;

/** Abandonne une reprise préparée ; sa trace reste (F-ANN-002, RB-ANN-003). */
final class AnnulerReprise
{
    use EnregistreAvecAudit, ModifieAnnee;

    public function executer(User $auteur, RepriseConfiguration $reprise): void
    {
        Autorisation::exigerPartout($auteur, 'annees.reprendre');

        $this->dansAnnee($reprise->cible_id, function () use ($auteur, $reprise): void {
            $actuelle = RepriseConfiguration::query()->lockForUpdate()->findOrFail($reprise->id);

            if ($actuelle->statut !== StatutReprise::Preparee) {
                $this->refuser('reprise', 'Cette reprise est déjà validée ou annulée.');
            }

            $this->enregistrer($auteur, $actuelle, ['statut' => StatutReprise::Annulee], 'annees.annuler_reprise');
        });

        $reprise->refresh();
    }
}

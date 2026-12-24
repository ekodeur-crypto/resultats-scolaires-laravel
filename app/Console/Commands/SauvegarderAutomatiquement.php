<?php

namespace App\Console\Commands;

use App\Enums\EtatSauvegarde;
use App\Enums\OrigineSauvegarde;
use App\Models\ReglageSauvegarde;
use App\Models\Sauvegarde;
use App\Support\Sauvegardes\Fabrique;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/** Fait la sauvegarde du jour si son heure est passée (F-SAU-001, RB-SAU-001). Lancée tous les quarts d'heure. */
#[Signature('sauvegardes:automatique')]
#[Description('Fait la sauvegarde du jour, si elle est due')]
class SauvegarderAutomatiquement extends Command
{
    /** Un échec passager se rattrape, sans remplir le registre toute la journée. */
    private const ESSAIS = 3;

    public function handle(): int
    {
        $reglage = ReglageSauvegarde::actuel();
        $heure = Carbon::parse(today()->toDateString().' '.$reglage->heure);
        // Avant l'heure du jour, c'est encore celle de la veille qui compte.
        $prevue = $heure->isFuture() ? $heure->subDay() : $heure;
        $faites = Sauvegarde::query()->where('origine', OrigineSauvegarde::Automatique)->where('date', '>=', $prevue)->get();

        if (! $reglage->actives || $faites->contains('etat', EtatSauvegarde::Reussie) || $faites->count() >= self::ESSAIS) {
            return self::SUCCESS;
        }

        $sauvegarde = Fabrique::creer(OrigineSauvegarde::Automatique);

        if (! $sauvegarde->utilisable()) {
            $this->error((string) $sauvegarde->erreur);

            return self::FAILURE;
        }

        $this->info("Sauvegarde faite : {$sauvegarde->fichier}");

        return self::SUCCESS;
    }
}

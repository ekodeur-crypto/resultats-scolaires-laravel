<?php

namespace App\Actions\Statistiques;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\RefuseOperation;
use App\Models\ReglageStatistiques;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/** Prépare le seuil de réussite et les tranches ; ils servent après ValiderParametres (décision 0016, V6, RB-CFG-004). */
final class PreparerReglageStatistiques
{
    use EnregistreAvecAudit, RefuseOperation;

    /** @param  array<string, mixed>  $donnees  base, seuil_reussite (vide : pas de taux), tranches : bornes croissantes de 0 à la base */
    public function executer(User $auteur, array $donnees): ReglageStatistiques
    {
        Autorisation::exigerPartout($auteur, 'configuration.modifier_parametres');
        $nombre = ['string', 'regex:/^\d{1,3}([.,]\d{1,2})?$/D'];
        $valides = Validator::make($donnees, [
            'base' => ['required', ...$nombre, 'not_regex:/^0+([.,]0+)?$/D'],
            'seuil_reussite' => ['present', 'nullable', ...$nombre],
            'tranches' => ['required', 'array', 'list', 'between:2,11'],
            'tranches.*' => ['required', ...$nombre],
        ])->validate();
        $base = str_replace(',', '.', $valides['base']);
        $seuil = blank($valides['seuil_reussite']) ? null : str_replace(',', '.', $valides['seuil_reussite']);
        $tranches = str_replace(',', '.', $valides['tranches']);

        if ($seuil !== null && BigDecimal::of($seuil)->isGreaterThan($base)) {
            $this->refuser('seuil_reussite', "Le seuil ne dépasse pas {$base}.");
        }

        foreach ($tranches as $i => $borne) {
            if ($i > 0 && BigDecimal::of($borne)->isLessThanOrEqualTo($tranches[$i - 1])) {
                $this->refuser('tranches', 'Écrivez les bornes de la plus petite à la plus grande.');
            }
        }

        // Sinon, des élèves ne seraient dans aucune tranche.
        if (! BigDecimal::of($tranches[0])->isZero() || ! BigDecimal::of($tranches[count($tranches) - 1])->isEqualTo($base)) {
            $this->refuser('tranches', "Les tranches vont de 0 à {$base}.");
        }

        return DB::transaction(function () use ($auteur, $base, $seuil, $tranches): ReglageStatistiques {
            $reglage = new ReglageStatistiques;
            $this->enregistrer($auteur, $reglage, ['base' => $base, 'seuil_reussite' => $seuil, 'tranches' => $tranches, 'version' => 1 + (int) ReglageStatistiques::query()->max('version')], 'configuration.modifier_parametres');

            return $reglage;
        });
    }
}

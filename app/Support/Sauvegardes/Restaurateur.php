<?php

namespace App\Support\Sauvegardes;

use App\Enums\OperationCritique;
use App\Enums\OrigineSauvegarde;
use App\Enums\ResultatOperation;
use App\Models\Restauration;
use App\Models\Sauvegarde;
use App\Models\User;
use App\Support\Audit\Journal;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Déroule une restauration : contrôle, copie de sécurité, remplacement, inscription au registre (F-SAU-005, RB-SAU-006).
 * N'accorde aucun droit : l'appelant l'a vérifié.
 */
final class Restaurateur
{
    public static function executer(Sauvegarde $sauvegarde, ?User $auteur, string $motif): Restauration
    {
        $verrou = Cache::lock('restauration', 3600);

        if (! $verrou->get()) {
            return self::inscrire($sauvegarde, null, $auteur, $motif, 'Une autre restauration est en cours.');
        }

        try {
            if (! $sauvegarde->utilisable() || ! Fabrique::controler($sauvegarde)) {
                return self::inscrire($sauvegarde, null, $auteur, $motif, $sauvegarde->erreur ?? 'Cette sauvegarde n’est pas utilisable.');
            }

            // Avant la copie de sécurité : inutile d'en faire une pour rien.
            Fabrique::avecCopieLocale($sauvegarde, Remplacement::exigerMemeVersion(...));
            $copie = Fabrique::creer(OrigineSauvegarde::AvantOperation, $auteur, OperationCritique::Restauration);

            if (! $copie->utilisable()) {
                return self::inscrire($sauvegarde, null, $auteur, $motif, "La copie de sécurité a échoué : {$copie->erreur}");
            }

            try {
                Fabrique::avecCopieLocale($sauvegarde, fn (string $chemin) => Remplacement::executer($chemin));
            } catch (Throwable $erreur) {
                report($erreur);

                return self::inscrire($sauvegarde, $copie, $auteur, $motif, Fabrique::raison($erreur));
            }

            return self::inscrire($sauvegarde, $copie, $auteur, $motif);
        } catch (Throwable $erreur) {
            report($erreur);

            return self::inscrire($sauvegarde, null, $auteur, $motif, Fabrique::raison($erreur));
        } finally {
            $verrou->release();
        }
    }

    private static function inscrire(Sauvegarde $sauvegarde, ?Sauvegarde $copie, ?User $auteur, string $motif, ?string $erreur = null): Restauration
    {
        $resultat = $erreur === null ? ResultatOperation::Reussi : ResultatOperation::Echoue;
        Journal::operation('sauvegardes.restaurer', "sauvegarde:{$sauvegarde->id}", $auteur,
            nouvelle: array_filter(['sauvegarde_du' => $sauvegarde->date->toDateTimeString(), 'copie' => $copie?->id, 'erreur' => $erreur]), motif: $motif, resultat: $resultat);

        return Restauration::query()->create([
            'sauvegarde_id' => $sauvegarde->id, 'copie_id' => $copie?->id, 'auteur_id' => $auteur?->id, 'date' => now(),
            'motif' => $motif, 'resultat' => $resultat, 'erreur' => $erreur === null ? null : mb_strimwidth($erreur, 0, 250, '…'),
        ]);
    }
}

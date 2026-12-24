<?php

namespace App\Actions\Sauvegardes;

use App\Actions\Concerns\RefuseOperation;
use App\Enums\ResultatOperation;
use App\Models\Restauration;
use App\Models\Sauvegarde;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Autorisation;
use App\Support\Sauvegardes\Restaurateur;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Restaure une sauvegarde : tout ce qui a été saisi depuis est perdu (F-SAU-005, RB-SAU-005, RB-SAU-006, AUT-014, REC-026).
 * Le droit ne vient d'aucun profil : il s'accorde sur le serveur, à une personne (décision 0016, V3).
 */
final class RestaurerSauvegarde
{
    use RefuseOperation;

    public function executer(User $auteur, Sauvegarde $sauvegarde, string $motDePasse, string $motif): Restauration
    {
        try {
            Autorisation::exigerPartout($auteur, 'sauvegardes.restaurer');
        } catch (AuthorizationException $refus) {
            $this->tracerRefus($auteur, $sauvegarde, 'Droit absent');

            throw $refus;
        }

        if (blank($motif)) {
            $this->refuser('motif', 'Indiquez le motif.');
        }

        $this->confirmerIdentite($auteur, $sauvegarde, $motDePasse);
        $restauration = Restaurateur::executer($sauvegarde, $auteur, trim($motif));

        return $restauration->resultat === ResultatOperation::Reussi
            ? $restauration
            : $this->refuser('sauvegarde', "La restauration n’a pas eu lieu, vos données n’ont pas changé. {$restauration->erreur}");
    }

    private function confirmerIdentite(User $auteur, Sauvegarde $sauvegarde, string $motDePasse): void
    {
        $cle = "restauration:{$auteur->id}";

        if (RateLimiter::tooManyAttempts($cle, (int) config('auth.connexion.essais'))) {
            $this->refuser('mot_de_passe', 'Trop d’essais. Réessayez dans quelques minutes.');
        }

        if (! Hash::check($motDePasse, User::query()->findOrFail($auteur->id)->password)) {
            RateLimiter::hit($cle, (int) config('auth.connexion.blocage_secondes'));
            $this->tracerRefus($auteur, $sauvegarde, 'Mot de passe incorrect');
            $this->refuser('mot_de_passe', 'Mot de passe incorrect.');
        }

        RateLimiter::clear($cle);
    }

    private function tracerRefus(User $auteur, Sauvegarde $sauvegarde, string $raison): void
    {
        Journal::operation('sauvegardes.restaurer', "sauvegarde:{$sauvegarde->id}", $auteur, nouvelle: ['refus' => $raison], resultat: ResultatOperation::Refuse);
    }
}

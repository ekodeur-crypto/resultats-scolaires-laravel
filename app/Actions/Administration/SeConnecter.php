<?php

namespace App\Actions\Administration;

use App\Enums\EvenementConnexion;
use App\Models\User;
use App\Support\Audit\Journal;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Vérifie un identifiant et un mot de passe, puis ouvre la session si le compte est actif
 * (F-ADM-002, SEC-007, F-AUD-001). Le message d'échec ne dit jamais si l'identifiant existe.
 */
final class SeConnecter
{
    /**
     * @return User le compte reconnu ; la session n'est ouverte que s'il est actif
     *
     * @throws ValidationException
     */
    public function executer(string $identifiant, string $motDePasse, string $ip): User
    {
        $cle = 'connexion:'.Str::lower($identifiant).'|'.$ip;
        $essais = (int) config('auth.connexion.essais');

        if (RateLimiter::tooManyAttempts($cle, $essais)) {
            $this->refuser($this->messageBlocage($cle));
        }

        $garde = Auth::guard('web');

        if (! $garde->validate(['identifiant' => $identifiant, 'password' => $motDePasse])) {
            RateLimiter::hit($cle, (int) config('auth.connexion.blocage_secondes'));
            $compte = $garde->getLastAttempted();
            Journal::connexion(EvenementConnexion::Echec, $identifiant, $compte, $ip);
            $restants = RateLimiter::remaining($cle, $essais);

            if ($restants === 0) {
                Journal::connexion(EvenementConnexion::CompteBloque, $identifiant, $compte, $ip);
                $this->refuser($this->messageBlocage($cle));
            }

            $this->refuser('Identifiant ou mot de passe incorrect. '.($restants === 1
                ? 'Il vous reste 1 essai avant un blocage temporaire.'
                : "Il vous reste {$restants} essais avant un blocage temporaire."));
        }

        RateLimiter::clear($cle);

        /** @var User $compte */
        $compte = $garde->getLastAttempted();

        if (! $compte->estActif()) {
            Journal::connexion(EvenementConnexion::Echec, $identifiant, $compte, $ip);

            return $compte;
        }

        $garde->login($compte);
        $compte->forceFill(['derniere_connexion' => now()])->save();
        Journal::connexion(EvenementConnexion::ConnexionReussie, $identifiant, $compte, $ip);

        return $compte;
    }

    private function messageBlocage(string $cle): string
    {
        $minutes = max(1, (int) ceil(RateLimiter::availableIn($cle) / 60));

        return "Trop d’essais. Réessayez dans {$minutes} minute".($minutes > 1 ? 's' : '').'.';
    }

    private function refuser(string $message): never
    {
        throw ValidationException::withMessages(['connexion' => $message]);
    }
}

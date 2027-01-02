<?php

namespace App\Livewire\Concerns;

use App\Support\Interface\Messages;
use Closure;
use Illuminate\Validation\ValidationException;

/**
 * Toasts d'erreur et de réussite (CF-001 § 5.4).
 * Les erreurs de champ restent sous le champ ; un refus d'opération devient un toast, avec un bouton s'il y a une suite.
 */
trait AfficheMessages
{
    /** Les champs des opérations ne portent pas les noms de ceux de l'écran : le refus devient un toast lisible. */
    protected function executerOperation(Closure $operation): void
    {
        try {
            $operation();
        } catch (ValidationException $e) {
            $this->signalerRefus($e);
        }
    }

    /** @param  ?array{libelle: string, url: string}  $action */
    protected function signalerErreur(string $message, ?array $action = null): void
    {
        $this->addError('general', $message);
        $this->annoncerErreur($message, $action);
    }

    /** Toast d'erreur sans poser l'erreur : à suivre d'un refus de validation. */
    protected function annoncerErreur(string $message, ?array $action = null): void
    {
        $this->dispatch('toast', etat: 'danger', message: $message, action: $action);
    }

    protected function signalerSucces(string $message): void
    {
        $this->dispatch('toast', etat: 'succes', message: $message, action: null);
    }

    /** @throws ValidationException */
    protected function signalerRefus(ValidationException $refus): never
    {
        $prepare = Messages::depuisRefus($refus, $this->contexteRefus());
        $this->annoncerErreur($prepare['message'], $prepare['action']);

        throw ValidationException::withMessages(['general' => [$prepare['message']]]);
    }

    /** @return array{annee?: int|null, examen?: int|null} */
    protected function contexteRefus(): array
    {
        return [];
    }
}

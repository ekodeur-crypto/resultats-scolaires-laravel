<?php

namespace App\Livewire\Concerns;

/**
 * Page à onglets dont chaque onglet a sa permission (SEC-002). La propriété publique $onglet peut être changée
 * depuis le navigateur : render() appelle cadrerOnglet() avant de lire les données.
 */
trait OngletsProteges
{
    /** @return array<string, array{string, string}> clé => [libellé, permission] */
    abstract private function ongletsPossibles(): array;

    /** @return array<string, string> onglets permis au compte connecté */
    private function onglets(): array
    {
        return array_map(
            fn (array $onglet): string => $onglet[0],
            array_filter($this->ongletsPossibles(), fn (array $onglet): bool => auth()->user()?->can($onglet[1]) ?? false),
        );
    }

    /** Ramène un onglet inconnu ou interdit au premier onglet permis ; aucun : refus. */
    private function cadrerOnglet(): void
    {
        $permis = $this->onglets();
        abort_if($permis === [], 403);

        if (! array_key_exists($this->onglet, $permis)) {
            $this->onglet = array_key_first($permis);
        }
    }
}

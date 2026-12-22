<?php

namespace App\Support;

use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ComponentAttributeBag;

/**
 * Relie un champ de formulaire (x-ui.input, select, textarea, date…) à son message d'erreur.
 *
 * Le champ connaît sa propriété Livewire (wire:model), ou son name dans un formulaire classique, et son id : il en déduit s'il est en erreur et désigne
 * le message affiché par x-ui.erreur, pour que les lecteurs d'écran l'annoncent (DESIGN.md § 7).
 */
final class EtatChamp
{
    /**
     * @return array{invalide: bool, decritPar: ?string} `decritPar` : valeur complète de aria-describedby
     */
    public static function pour(ComponentAttributeBag $attributs, ?ViewErrorBag $erreurs, bool $invalide = false): array
    {
        $propriete = $attributs->whereStartsWith('wire:model')->first() ?? $attributs->get('name');
        $enErreur = is_string($propriete) && $erreurs !== null && $erreurs->has($propriete);
        $id = $attributs->get('id');

        $ids = array_filter([
            $attributs->get('aria-describedby'),
            $enErreur && $id ? self::idErreur($id) : null,
        ]);

        return ['invalide' => $invalide || $enErreur, 'decritPar' => $ids === [] ? null : implode(' ', $ids)];
    }

    public static function idErreur(string $idChamp): string
    {
        return $idChamp.'-erreur';
    }
}

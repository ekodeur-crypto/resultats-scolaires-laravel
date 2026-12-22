<?php

namespace App\Models\Concerns;

use LogicException;

/**
 * Des paramètres validés ne changent plus : on crée une nouvelle version (RB-CFG-002, RB-CFG-003).
 * Seule leur désignation comme version courante peut encore bouger.
 */
trait FigeApresValidation
{
    protected static function bootFigeApresValidation(): void
    {
        static::updating(function (self $parametres): void {
            $modifies = array_diff(array_keys($parametres->getDirty()), ['est_courante', 'updated_at']);

            if ($parametres->getOriginal('validee_le') !== null && $modifies !== []) {
                throw new LogicException('Ces paramètres sont validés : créez une nouvelle version.');
            }
        });
    }
}

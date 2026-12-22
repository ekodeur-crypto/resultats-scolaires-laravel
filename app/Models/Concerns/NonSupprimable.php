<?php

namespace App\Models\Concerns;

use LogicException;

/**
 * Aucune donnée scolaire n'est supprimée (règles § 3, RB-ARC-005) : on change un statut,
 * on ferme une date ou on crée une version.
 */
trait NonSupprimable
{
    public function delete(): never
    {
        throw new LogicException('Suppression interdite : '.class_basename($this).' se désactive, se ferme ou se versionne.');
    }
}

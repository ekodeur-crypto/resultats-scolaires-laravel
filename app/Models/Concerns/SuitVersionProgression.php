<?php

namespace App\Models\Concerns;

use App\Models\VersionProgression;
use LogicException;

/** Une ligne d'une version validée ne change plus : on prépare une nouvelle version (RB-CFG-002). */
trait SuitVersionProgression
{
    abstract protected function versionConcernee(): ?VersionProgression;

    protected static function bootSuitVersionProgression(): void
    {
        static::saving(function (self $ligne): void {
            if ($ligne->versionConcernee()?->validee_le !== null) {
                throw new LogicException('Ces règles sont validées : préparez une nouvelle version.');
            }
        });
    }
}

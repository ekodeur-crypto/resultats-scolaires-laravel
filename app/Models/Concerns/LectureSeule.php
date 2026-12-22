<?php

namespace App\Models\Concerns;

use LogicException;

/** Une ligne de journal ne se modifie plus après son écriture (RB-AUD-003). */
trait LectureSeule
{
    use NonSupprimable;

    protected static function bootLectureSeule(): void
    {
        static::updating(function (): never {
            throw new LogicException('Un journal est en lecture seule.');
        });
    }
}

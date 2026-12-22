<?php

namespace App\Models\Concerns;

use Illuminate\Database\Query\Builder;
use LogicException;

/** Une ligne de journal ne se modifie plus après son écriture (RB-AUD-003). */
trait LectureSeule
{
    use NonSupprimable;

    /** @param  Builder  $query */
    public function newEloquentBuilder($query): RequeteLectureSeule
    {
        return new RequeteLectureSeule($query);
    }

    protected static function bootLectureSeule(): void
    {
        static::updating(function (): never {
            throw new LogicException('Un journal est en lecture seule.');
        });
    }
}

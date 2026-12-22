<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use LogicException;

/** Requêtes d'un journal : on ajoute et on lit, on ne modifie ni n'efface en masse (RB-AUD-003). */
class RequeteLectureSeule extends Builder
{
    public function update(array $values): never
    {
        $this->refuser();
    }

    public function delete(): never
    {
        $this->refuser();
    }

    public function forceDelete(): never
    {
        $this->refuser();
    }

    public function upsert(array $values, $uniqueBy, $update = null): never
    {
        $this->refuser();
    }

    public function increment($column, $amount = 1, array $extra = []): never
    {
        $this->refuser();
    }

    public function decrement($column, $amount = 1, array $extra = []): never
    {
        $this->refuser();
    }

    public function truncate(): never
    {
        $this->refuser();
    }

    private function refuser(): never
    {
        throw new LogicException('Un journal est en lecture seule.');
    }
}

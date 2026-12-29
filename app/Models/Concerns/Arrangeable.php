<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** For models staff put in order by hand. "position" counts from 0 among the siblings. */
trait Arrangeable
{
    /** @return Builder<static> */
    protected function siblings(): Builder
    {
        return static::query()->arranged();
    }

    public function placeLast(): void
    {
        $this->position = ($this->siblings()->max('position') ?? -1) + 1;
    }

    public function shift(int $steps): void
    {
        DB::transaction(function () use ($steps) {
            $ids = $this->siblings()->lockForUpdate()->pluck('id')->all();
            $from = array_search($this->id, $ids, true);
            $to = max(0, min(count($ids) - 1, $from + $steps));

            array_splice($ids, $from, 1);
            array_splice($ids, $to, 0, [$this->id]);

            foreach ($ids as $position => $id) {
                static::query()->whereKey($id)->update(['position' => $position]);
            }
        });
    }
}

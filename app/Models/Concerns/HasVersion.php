<?php

namespace App\Models\Concerns;

/** Lets a form, or an undo, notice that someone else has edited the record since. */
trait HasVersion
{
    /** Leaves out the position, because moving one card renumbers all the others. */
    public function version(): string
    {
        return hash('xxh128', json_encode($this->only(array_diff($this->getFillable(), ['position'])), JSON_THROW_ON_ERROR));
    }
}

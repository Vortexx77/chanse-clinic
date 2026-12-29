<?php

namespace App\Models;

use App\Models\Concerns\Arrangeable;
use App\Models\Concerns\HasVersion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['slug', 'name', 'summary', 'offers', 'photo', 'picture', 'booking_option', 'position', 'is_visible'])]
class Department extends Model
{
    // Deleted services stay in the table, so that booking knows which standard options to close.
    use Arrangeable, HasVersion, SoftDeletes;

    protected $attributes = ['picture' => 'care', 'is_visible' => true];

    protected function casts(): array
    {
        return ['offers' => 'array', 'is_visible' => 'boolean'];
    }

    #[Scope]
    protected function arranged(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_visible', true)->arranged();
    }

    /** The choice its "Book" link fills in. */
    public function bookingChoice(): string
    {
        return $this->booking_option ?? $this->name;
    }
}

<?php

namespace App\Models;

use App\Enums\StaffGroup;
use App\Models\Concerns\Arrangeable;
use App\Models\Concerns\HasVersion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'job_title', 'staff_group', 'photo', 'position', 'is_visible'])]
class StaffMember extends Model
{
    use Arrangeable {
        siblings as private everyone;
    }
    use HasVersion;

    protected $attributes = ['is_visible' => true];

    protected function casts(): array
    {
        return ['staff_group' => StaffGroup::class, 'is_visible' => 'boolean'];
    }

    /** Staff are ordered within their own group. */
    protected function siblings(): Builder
    {
        return $this->everyone()->where('staff_group', $this->staff_group);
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
}

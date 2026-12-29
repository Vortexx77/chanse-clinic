<?php

namespace App\Support;

use App\Models\Department;

final class BookingOptions
{
    /**
     * What a patient can choose: the standard options, without those staff have hidden
     * or deleted, and any service staff have added that no standard option covers.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        $departments = Department::withTrashed()->arranged()->get(['name', 'booking_option', 'is_visible', 'deleted_at']);
        [$shown, $gone] = $departments->partition(fn (Department $department) => $department->is_visible && ! $department->trashed());
        $closed = $gone->pluck('booking_option')->diff($shown->pluck('booking_option'));
        $added = $shown->whereNull('booking_option')->pluck('name');

        return collect(array_keys(config('clinic.booking_options')))->diff($closed)->merge($added)->unique()->values()->all();
    }
}

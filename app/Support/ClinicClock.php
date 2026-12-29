<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class ClinicClock
{
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('clinic.timezone'));
    }

    public static function today(): CarbonImmutable
    {
        return self::now()->startOfDay();
    }

    /** The day staff are working on. Night visits run to 6 am, so until then it is still yesterday's list. */
    public static function workingDay(): CarbonImmutable
    {
        return self::now()->subHours(6)->startOfDay();
    }

    public static function lastBookableDay(): CarbonImmutable
    {
        return self::today()->addDays(config('clinic.booking_days'));
    }

    /** "Today", "Tomorrow" or "Wed 30 Dec". Pass inline for the middle of a sentence. */
    public static function dayName(CarbonInterface $day, bool $inline = false): string
    {
        $name = match ($day->toDateString()) {
            self::today()->subDay()->toDateString() => 'Yesterday',
            self::today()->toDateString() => 'Today',
            self::today()->addDay()->toDateString() => 'Tomorrow',
            default => null,
        };

        return $name ? ($inline ? lcfirst($name) : $name) : $day->format('D j M');
    }

    /** "6 min", "1 hr 36 min" or "3 days" since a moment. */
    public static function age(CarbonInterface $moment): string
    {
        $minutes = max(0, (int) $moment->diffInMinutes(now()));

        return match (true) {
            $minutes < 1 => 'less than a minute',
            $minutes < 60 => "{$minutes} min",
            $minutes < 1440 => intdiv($minutes, 60).' hr'.($minutes % 60 ? ' '.($minutes % 60).' min' : ''),
            default => intdiv($minutes, 1440).(intdiv($minutes, 1440) === 1 ? ' day' : ' days'),
        };
    }
}

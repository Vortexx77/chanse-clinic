<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

enum TimeSlot: string
{
    case Morning = 'morning';
    case Afternoon = 'afternoon';
    case Evening = 'evening';
    case Night = 'night';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function hours(): string
    {
        return match ($this) {
            self::Morning => '6 am to 12 pm',
            self::Afternoon => '12 to 5 pm',
            self::Evening => '5 to 10 pm',
            self::Night => 'from 10 pm',
        };
    }

    /**
     * Hours on a clinic day that runs from 6 am to 6 am, so night ends at 30.
     *
     * @return array{int, int}
     */
    public function span(): array
    {
        return match ($this) {
            self::Morning => [6, 12],
            self::Afternoon => [12, 17],
            self::Evening => [17, 22],
            self::Night => [22, 30],
        };
    }

    /** Night runs past midnight, so it never closes on its own calendar day. */
    public function hasEndedOn(CarbonImmutable $day, CarbonImmutable $clinicNow): bool
    {
        return $this !== self::Night
            && $day->isSameDay($clinicNow)
            && $clinicNow->hour >= $this->span()[1];
    }
}

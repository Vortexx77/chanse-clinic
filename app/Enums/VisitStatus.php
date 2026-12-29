<?php

namespace App\Enums;

enum VisitStatus: string
{
    case Requested = 'requested';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return $this === self::Requested ? 'Needs a call' : ucfirst($this->value);
    }

    /** What the front desk is told after moving a request here. */
    public function announcement(string $name): string
    {
        return match ($this) {
            self::Requested => "{$name} is back in the call list.",
            self::Confirmed => "{$name} is confirmed.",
            self::Completed => "{$name} is marked completed.",
            self::Cancelled => "{$name} is cancelled.",
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Requested || $this === self::Confirmed;
    }
}

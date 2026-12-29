<?php

namespace App\Enums;

enum StaffGroup: string
{
    case Doctors = 'doctors';
    case Nursing = 'nursing';
    case Laboratory = 'laboratory';
    case Support = 'support';

    public function label(): string
    {
        return $this === self::Nursing ? 'Nurses and midwives' : ucfirst($this->value);
    }
}

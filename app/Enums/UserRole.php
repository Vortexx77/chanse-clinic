<?php

namespace App\Enums;

enum UserRole: string
{
    case Staff = 'staff';
    case Admin = 'admin';

    public function label(): string
    {
        return $this === self::Admin ? 'Administrator' : 'Front desk';
    }
}

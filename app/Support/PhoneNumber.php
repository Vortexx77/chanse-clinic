<?php

namespace App\Support;

final class PhoneNumber
{
    /** Returns E.164, or null when the number cannot be called. */
    public static function normalise(?string $input): ?string
    {
        // Numbers pasted from contacts can carry no-break spaces and invisible direction marks.
        $digits = (string) preg_replace('/[\s\p{Z}\p{Cf}.-]/u', '', (string) $input);

        // The bracketed zero in +44 (0) 7911… is only for callers inside the country.
        $digits = str_replace(['(', ')'], '', (string) preg_replace('/^((?:\+|00)\d{1,3})\(0\)/', '$1', $digits));

        $digits = (string) preg_replace('/^00/', '+', $digits);

        // Some people keep the local zero after the country code, even without brackets.
        if (preg_match('/^(?:\+?2560?|0)([2-7]\d{8})$/', $digits, $match)) {
            return '+256'.$match[1];
        }

        return preg_match('/^\+(?!256)[1-9]\d{8,14}$/', $digits) ? $digits : null;
    }

    /** 256759130250 becomes 0759 130 250; foreign numbers stay international. */
    public static function display(string $number): string
    {
        $digits = ltrim($number, '+');

        return preg_match('/^256(\d{3})(\d{3})(\d{3})$/', $digits, $part)
            ? "0{$part[1]} {$part[2]} {$part[3]}"
            : "+{$digits}";
    }
}

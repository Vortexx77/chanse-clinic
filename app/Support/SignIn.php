<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie as CookieHeader;

final class SignIn
{
    private const DEVICE_COOKIE = 'known_device';

    private const DEVICE_DAYS = 180;

    /** MySQL ignores accents and case when it looks an email up, so "désk@" must count as "desk@". */
    public static function accountKey(mixed $email): string
    {
        return is_string($email) ? Str::transliterate(Str::lower(trim($email))) : '';
    }

    /** The cookie grants nothing by itself. It only spares its browser the limit shared by strangers. */
    public static function rememberDevice(string $email): CookieHeader
    {
        return Cookie::make(self::DEVICE_COOKIE, self::accountKey($email), self::DEVICE_DAYS * 1440, path: '/admin', sameSite: 'strict');
    }

    public static function knowsDevice(Request $request, string $account): bool
    {
        return $account !== '' && $request->cookie(self::DEVICE_COOKIE) === $account;
    }
}

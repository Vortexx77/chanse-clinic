<?php

namespace App\Providers;

use App\Support\PhoneNumber;
use App\Support\SignIn;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\Response;

class RateLimitServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Ugandan mobile networks put many people behind one address, so the
        // address limits are loose and the phone number carries the tighter one.
        RateLimiter::for('patients', function (Request $request) {
            $phone = $request->input('phone');
            $number = is_string($phone) ? PhoneNumber::normalise($phone) : null;
            $network = self::network($request);

            return [
                Limit::perMinute(20)->by("network:{$network}"),
                // Only accepted requests count, so mistakes and abuse can't use up a shared address for the day.
                Limit::perDay(100)->by("network-day:{$network}")->after(self::wasAccepted(...)),
                Limit::perHour(10)->by($number ? "phone:{$number}" : "no-phone:{$network}"),
            ];
        });

        RateLimiter::for('newsletter', fn (Request $request) => [
            Limit::perMinute(5)->by('minute:'.self::network($request)),
            Limit::perDay(50)->by('day:'.self::network($request)),
        ]);

        RateLimiter::for('sign-in', function (Request $request) {
            $account = SignIn::accountKey($request->input('email'));
            $network = self::network($request);
            $limits = [
                Limit::perMinute(5)->by("pair:{$account}|{$network}"),
                Limit::perMinute(30)->by("network:{$network}"),
            ];

            // Slows a guesser who keeps changing address. A browser that has signed in to this
            // account before is exempt, or anyone could lock its owner out by guessing badly.
            if (! SignIn::knowsDevice($request, $account)) {
                $limits[] = Limit::perHour(100)->by("account:{$account}");
            }

            return array_map(fn (Limit $limit) => $limit->response(function (Request $request, array $headers) {
                Log::warning('admin.sign_in_throttled', ['ip' => $request->ip()]);

                throw new ThrottleRequestsException('Too many tries.', headers: $headers);
            }), $limits);
        });
    }

    /** One home or office gets a whole /64 of IPv6 addresses, so the first half identifies it. */
    private static function network(Request $request): string
    {
        $address = (string) $request->ip();
        $packed = inet_pton($address);

        return $packed !== false && strlen($packed) === 16 ? bin2hex(substr($packed, 0, 8)) : $address;
    }

    private static function wasAccepted(Response $response): bool
    {
        return $response->getStatusCode() === 201
            || in_array($response->headers->get('Location'), [route('visits.received'), route('contact').'#message'], true);
    }
}

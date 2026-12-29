<?php

namespace App\Support;

use Closure;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * How often something may be sent, so nobody can flood the website or guess passwords. Used in the routes as throttle:<name>.
 * Signed-in people are counted by account, because many phones here share one internet address.
 */
class RateLimits
{
    public static function register(): void
    {
        // every page and form together, before anything is looked up; Telegram's own servers prove themselves with a secret
        RateLimiter::for('site', fn (Request $request) => $request->is('telegram/webhook') ? Limit::none() : [
            Limit::perMinute(300)->by('all:'.$request->ip()),
            ...($request->isMethodSafe() ? [] : [Limit::perMinute(60)->by('send:'.$request->ip())]),
        ]);

        RateLimiter::for('login', function (Request $request) {
            $name = self::loginName($request);

            return self::limits('username', [
                Limit::perMinute(5)->by('one:'.$name.'|'.$request->ip()),
                Limit::perMinute(20)->by('ip:'.$request->ip()),
                Limit::perHour(30)->by('name:'.$name), // the same account from many addresses
            ]);
        });

        RateLimiter::for('sign-up', self::forAccount('phone', 10, Limit::perDay(30)));
        RateLimiter::for('password', self::forAccount('current_password', 5, Limit::perHour(20)));
        RateLimiter::for('phone', self::forAccount('phone', 5, Limit::perDay(10)));
        RateLimiter::for('receipt', self::forAccount('receipt', 5, Limit::perDay(20)));
        RateLimiter::for('booking', self::forAccount('booking', 10, Limit::perDay(40)));
        RateLimiter::for('question', self::forAccount('message', 5, Limit::perDay(20)));
    }

    private static function forAccount(string $field, int $perMinute, Limit $longer): Closure
    {
        return function (Request $request) use ($field, $perMinute, $longer) {
            $who = match (true) {
                $request->is('dashboard/*') => 'staff:'.$request->user('web')?->id,
                $request->user('customer') !== null => 'customer:'.$request->user('customer')->id,
                default => 'ip:'.$request->ip(),
            };

            return self::limits($field, [Limit::perMinute($perMinute)->by('short:'.$who), (clone $longer)->by('long:'.$who)]);
        };
    }

    /**
     * The form shows the message at this field.
     *
     * @param  list<Limit>  $limits
     * @return list<Limit>
     */
    private static function limits(string $field, array $limits): array
    {
        return array_map(fn (Limit $limit) => $limit->response(fn (Request $request, array $headers) => throw ValidationException::withMessages([$field => match (true) {
            $headers['Retry-After'] <= 60 => 'Please wait a minute and try again.',
            $headers['Retry-After'] <= 3600 => 'Too many tries. Please try again in an hour.',
            default => 'Too many tries. Please try again tomorrow.',
        }])->status(429)), $limits);
    }

    /** One phone number counts as one, however it is written. */
    private static function loginName(Request $request): string
    {
        $name = $request->input('username');
        $name = is_string($name) ? mb_strtolower(trim($name)) : '';

        return hash('sha256', CambodianPhone::normalize($name) ?? $name);
    }
}

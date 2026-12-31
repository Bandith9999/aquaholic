<?php

namespace App\Http\Middleware;

use App\Models\SiteVisit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Counts the visitors of the public pages in the site_visits table. The numbers are not shown on the website. */
class CountVisit
{
    public const COOKIE = 'aqua_visitor';

    private const DAYS = 365;

    private const NEW_VISITORS_AN_HOUR = 60; // from one address, so a script without cookies cannot fill the table

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() !== 200 || ! self::counts($request)) {
            return $response;
        }
        $visitor = self::visitor($request);
        if ($visitor === null) {
            if (! RateLimiter::attempt('new-visitor:'.$request->ip(), self::NEW_VISITORS_AN_HOUR, fn () => true, 3600)) {
                return $response;
            }
            $visitor = (string) Str::ulid();
        }
        Cookie::queue(self::COOKIE, $visitor, self::DAYS * 24 * 60);
        $page = (string) $request->route()->getName();
        defer(fn () => SiteVisit::record($visitor, $page)); // after the page is sent

        return $response;
    }

    /** Not the staff, search engines and link previews, or pages the browser only loads ahead. */
    public static function counts(Request $request): bool
    {
        return ! Auth::guard('web')->check()
            && $request->headers->get('Purpose', $request->headers->get('Sec-Purpose')) === null
            && $request->userAgent() !== null
            && ! preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|curl|wget|python|headless|lighthouse|monitor/i', $request->userAgent());
    }

    public static function visitor(Request $request): ?string
    {
        $visitor = $request->cookie(self::COOKIE);

        return is_string($visitor) && Str::isUlid($visitor) ? $visitor : null;
    }
}

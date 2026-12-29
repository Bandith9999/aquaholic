<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Tells browsers to use https only, not to show the website inside another one, and not to guess file types. */
class SecurityHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->add([
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            ...($request->isSecure() ? ['Strict-Transport-Security' => 'max-age=31536000'] : []),
        ]);
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }
}

<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Auth\CustomerSignInController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Parents who signed up with Google or Telegram first add their phone number and a password (AccountSetupController). */
class EnsureCustomerIsSetUp
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user('customer')?->isSetUp() ?? true) {
            return $next($request);
        }
        // the booking and enquiry forms then go to the sign in page, which leads back here
        abort_if($request->expectsJson() && ! $request->hasHeader('X-Inertia'), 401);

        $path = '/'.$request->path();
        if (in_array($path, CustomerSignInController::RETURN_TO, true)) {
            $request->session()->put('setup_next', $path);
        }

        return redirect()->route('account.setup');
    }
}

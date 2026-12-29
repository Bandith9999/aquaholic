<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** A changed password signs a parent out on their other devices. Staff have auth.session for this. */
class EndOldCustomerSessions
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('customer');
        if (($customer = $guard->user()) && $request->session()->get($this->key($customer->id), $this->mark($customer->password)) !== $this->mark($customer->password)) {
            $request->session()->forget($this->key($customer->id));
            $guard->logoutCurrentDevice();
            $request->session()->regenerate();
        }

        $response = $next($request);

        if ($customer = $guard->user()) { // after the page: this device may just have changed it
            $request->session()->put($this->key($customer->id), $this->mark($customer->password));
        }

        return $response;
    }

    private function key(int $id): string
    {
        return 'customer_password_'.$id;
    }

    private function mark(?string $password): string
    {
        return hash_hmac('sha256', (string) $password, (string) config('app.key'));
    }
}

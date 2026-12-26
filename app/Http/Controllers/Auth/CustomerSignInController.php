<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Support\SocialSignIn;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/** Swimmers sign up and sign in with Google or Telegram. Staff use LoginController. */
class CustomerSignInController extends Controller
{
    public function create(): Response|RedirectResponse
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('account');
        }

        return Inertia::render('sign-in');
    }

    /**
     * Google and Telegram only return to the address registered with them, and the session belongs to one
     * address, so a visitor on another one (127.0.0.1, www) is moved to APP_URL before starting.
     */
    public function redirect(Request $request, string $provider): RedirectResponse
    {
        abort_unless(SocialSignIn::isReady($provider), 404);

        $home = rtrim((string) config('app.url'), '/');
        if ($request->getHost() !== parse_url($home, PHP_URL_HOST)) {
            return redirect()->away($home.route('customer.redirect', $provider, absolute: false));
        }

        return redirect()->away(SocialSignIn::authorizeUrl($request, $provider));
    }

    /** Back from Google or Telegram: the first visit creates the account. */
    public function callback(Request $request, string $provider): RedirectResponse
    {
        abort_unless(SocialSignIn::isReady($provider), 404);

        try {
            $claims = SocialSignIn::claims($request, $provider);
        } catch (RuntimeException|RequestException|ConnectionException $e) {
            if (! $request->has('error')) { // "error" is sent when the visitor pressed cancel
                report($e);
            }

            return redirect()->route('sign-in')->withErrors(['sign_in' => 'Sign in did not finish. Please try again.']);
        }

        $username = $claims['preferred_username'] ?? null;
        $customer = Customer::firstOrNew(['provider' => $provider, 'provider_id' => (string) $claims['sub']]);
        $customer->fill([
            'name' => Str::limit(trim($claims['name'] ?? '') ?: ($username ?: 'Swimmer'), 117),
            'email' => ($claims['email_verified'] ?? false) ? ($claims['email'] ?? null) : null,
            'contact' => $customer->contact ?? ($provider === 'telegram' && $username ? '@'.$username : null),
            'last_login_at' => now(),
        ])->save();

        Auth::guard('customer')->login($customer, remember: true);
        $request->session()->regenerate();

        return redirect()->route('account');
    }

    /** Signs out the swimmer only; a staff login in the same browser stays. */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}

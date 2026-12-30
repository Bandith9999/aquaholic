<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use App\Support\CambodianPhone;
use App\Support\SocialSignIn;
use App\Support\TelegramBot;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * Parents sign up and sign in with Google or Telegram; staff who connected their Telegram in the dashboard come in with it too.
 * The same page has the username form for staff (LoginController).
 */
class CustomerSignInController extends Controller
{
    /** Pages that ask visitors to sign in and get them back afterwards. */
    public const RETURN_TO = ['/book', '/contact'];

    public function create(Request $request): Response|RedirectResponse
    {
        if (Auth::guard('customer')->check()) {
            return redirect($this->next($request) ?? route('account'));
        }
        if (Auth::guard('web')->check()) { // staff are not parents, also when they came to book
            return redirect()->route('dashboard.index');
        }

        return Inertia::render('sign-in', ['next' => $this->next($request)]);
    }

    private function next(Request $request): ?string
    {
        return in_array($request->query('next'), self::RETURN_TO, true) ? $request->query('next') : null;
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
            return redirect()->away($home.route('customer.redirect', [$provider, 'next' => $this->next($request)], absolute: false));
        }
        $request->session()->put('sign_in_next', $this->next($request));

        return redirect()->away(SocialSignIn::authorizeUrl($request, $provider));
    }

    /** Back from Google or Telegram: the first visit creates the account. */
    public function callback(Request $request, string $provider): RedirectResponse
    {
        abort_unless(SocialSignIn::isReady($provider), 404);
        if (! $request->hasAny(['state', 'code', 'error'])) { // opened directly, e.g. by a search engine
            return redirect()->route('sign-in');
        }
        $next = $request->session()->pull('sign_in_next');

        try {
            $claims = SocialSignIn::claims($request, $provider);
        } catch (RuntimeException|RequestException|ConnectionException $e) {
            if (Auth::guard('customer')->check()) { // the same answer again: they went back or reloaded after signing in
                return redirect($next ?? route('account'));
            }
            if (Auth::guard('web')->check()) {
                return redirect()->route('dashboard.index');
            }
            if (! $request->has('error')) { // "error" is sent when the visitor pressed cancel
                report($e);
            }

            return redirect()->route('sign-in', ['next' => $next])->withErrors(['sign_in' => 'Sign in did not finish. Please try again.']);
        }

        if ($provider === 'telegram' && $staff = $this->staff($claims)) {
            if ($name = TelegramBot::name($claims['preferred_username'] ?? null)) {
                $staff->update(['telegram_username' => $name]);
            }

            return $this->welcomeStaff($request, $staff);
        }

        $username = $claims['preferred_username'] ?? null;
        $photo = $claims['picture'] ?? null;
        $customer = Customer::firstOrNew(['provider' => $provider, 'provider_id' => (string) $claims['sub']]);
        if ($customer->disabled_at) {
            return redirect()->route('sign-in', ['next' => $next])->withErrors(['sign_in' => 'This account is disabled. Please contact Aquaholic.']);
        }
        $customer->fill([
            'name' => Str::limit(trim($claims['name'] ?? '') ?: ($username ?: 'Swimmer'), 117),
            'photo' => is_string($photo) && str_starts_with($photo, 'https://') && strlen($photo) <= 1000 ? $photo : null,
            'email' => ($claims['email_verified'] ?? false) ? ($claims['email'] ?? null) : null,
            'contact' => $customer->contact ?? ($provider === 'telegram' && $username ? '@'.$username : null),
            'last_login_at' => now(),
        ])->save();

        $phone = $customer->isSetUp() ? null : $this->phone($claims);
        if ($phone && $provider === 'telegram' && $customer->canUsePhone($phone, canClaim: true)) {
            $customer = $customer->signUpWithPhone($phone); // nothing left to ask
            $next = TelegramBot::afterSignUp($customer, $next);
        }

        Auth::guard('customer')->login($customer, remember: true);
        $request->session()->regenerate();
        $request->session()->put('sign_up_phone', $phone); // filled in for them if the setup page is still needed
        $request->session()->put('customer_provider', $provider); // lets them set a new password without the old one

        return redirect($next ?? route('account'));
    }

    /**
     * The admin or coach who connected this Telegram. "id" is the Telegram user, the same number as their chat with the bot; "sub" is another one.
     *
     * @param  array<string, mixed>  $claims
     */
    private function staff(array $claims): ?User
    {
        $id = filter_var($claims['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id ? User::firstWhere('telegram_chat_id', $id) : null;
    }

    /** Like the username form without "Keep me signed in". */
    private function welcomeStaff(Request $request, User $staff): RedirectResponse
    {
        if ($staff->disabled_at) {
            return redirect()->route('sign-in')->withErrors(['sign_in' => 'This account is disabled. Please ask an admin.']);
        }
        Auth::guard('web')->login($staff);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard.index'));
    }

    /**
     * Telegram sends the phone number when the visitor agrees to share it. Numbers from other countries can't be used here.
     *
     * @param  array<string, mixed>  $claims
     */
    private function phone(array $claims): ?string
    {
        $phone = ($claims['phone_number_verified'] ?? true) ? ($claims['phone_number'] ?? null) : null;

        return is_string($phone) || is_int($phone) ? CambodianPhone::normalize((string) $phone) : null;
    }

    /** Signs out the swimmer only; a staff login in the same browser stays. */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->forget(['customer_provider', 'setup_next', 'sign_up_phone']);
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}

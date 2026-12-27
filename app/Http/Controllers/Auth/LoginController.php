<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use App\Support\CambodianPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** One form for everyone: admins and coaches use their username, parents their phone number. Parents sign up with Google or Telegram (CustomerSignInController). */
class LoginController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('sign-in', ['next' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt(['username' => trim($request->input('username')), 'password' => $request->input('password')], $request->boolean('remember'))) {
            $phone = CambodianPhone::normalize($request->input('username'));
            if ($phone && Auth::guard('customer')->attempt(['phone' => $phone, 'password' => $request->input('password')], $request->boolean('remember'))) {
                return $this->welcomeCustomer($request);
            }
            $this->refuse($request, $phone);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard.index'));
    }

    private function welcomeCustomer(Request $request): RedirectResponse
    {
        Auth::guard('customer')->user()->update(['last_login_at' => now()]);
        $request->session()->regenerate();
        $request->session()->forget('customer_provider');
        $next = $request->input('next');

        return redirect(in_array($next, CustomerSignInController::RETURN_TO, true) ? $next : route('account'));
    }

    /** Someone with the right password is told that their account is disabled. */
    private function refuse(Request $request, ?string $phone): never
    {
        $isRight = fn (User|Customer|null $account) => $account?->disabled_at && Hash::check($request->input('password'), $account->getAuthPassword());

        throw ValidationException::withMessages(['username' => match (true) {
            $isRight(User::firstWhere('username', trim($request->input('username')))) => 'This account is disabled. Please ask an admin.',
            $phone && $isRight(Customer::firstWhere('phone', $phone)) => 'This account is disabled. Please contact Aquaholic.',
            default => 'These details do not match our records.',
        }]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}

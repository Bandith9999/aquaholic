<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\CambodianPhone;
use App\Support\TelegramBot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The last step of signing up: a phone number and password, to log in with next time. With the number of an
 * account an admin added, the parent becomes the owner of that account and its swimmers and lessons.
 */
class AccountSetupController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer) {
            return redirect()->route('sign-in');
        }
        if ($customer->isSetUp()) {
            return redirect()->route('account');
        }

        return Inertia::render('account-setup', ['phone' => $request->session()->get('sign_up_phone') ?? CambodianPhone::normalize($customer->contact)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer || $customer->isSetUp()) {
            return redirect()->route($customer ? 'account' : 'sign-in');
        }

        $data = $request->validate([
            'phone' => $customer->phoneRules(canClaim: true),
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ], [
            'password.confirmed' => 'The two passwords do not match.',
            'password.min' => $weak = 'Use at least 8 characters, with letters and numbers.',
            'password.password.letters' => $weak,
            'password.password.numbers' => $weak,
        ]);

        $account = $customer->signUpWithPhone(CambodianPhone::normalize($data['phone']));
        $account->update(['password' => $data['password']]);
        if (! $account->is($customer)) {
            Auth::guard('customer')->login($account, remember: true);
        }
        $request->session()->forget('sign_up_phone');

        return redirect(TelegramBot::afterSignUp($account, $request->session()->pull('setup_next')));
    }
}

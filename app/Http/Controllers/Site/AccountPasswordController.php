<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\TelegramBot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** Parents change their password. After signing in with Google or Telegram the old one is not asked, for when it is forgotten. */
class AccountPasswordController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $customer = $request->user('customer');
        $data = $request->validate([
            'current_password' => $customer->asksOldPassword() ? ['required', 'string', 'current_password:customer'] : ['nullable'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ], [
            'current_password.current_password' => 'This is not your current password.',
            'password.confirmed' => 'The two new passwords do not match.',
            'password.min' => $weak = 'Use at least 8 characters, with letters and numbers.',
            'password.password.letters' => $weak,
            'password.password.numbers' => $weak,
        ]);

        $customer->update(['password' => $data['password']]);
        $customer->setRememberToken(Str::random(60)); // "keep me signed in" ends on other devices
        $customer->save();
        Auth::guard('customer')->login($customer, remember: true);
        TelegramBot::warn($customer, 'Password changed');

        return back();
    }
}

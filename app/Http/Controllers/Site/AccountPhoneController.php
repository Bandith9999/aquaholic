<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\CambodianPhone;
use App\Support\TelegramBot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Parents change the phone number they log in with. The password is asked if they have one, except after signing in with Google or Telegram. */
class AccountPhoneController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $customer = $request->user('customer');
        $data = $request->validate([
            'phone' => $customer->phoneRules(),
            'current_password' => $customer->asksOldPassword() ? ['required', 'string', 'current_password:customer'] : ['nullable'],
        ], ['current_password.current_password' => 'This is not your current password.']);

        $customer->changePhone(CambodianPhone::normalize($data['phone']));
        TelegramBot::warn($customer, 'Phone number changed');

        return back();
    }
}

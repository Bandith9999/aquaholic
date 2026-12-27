<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\CambodianPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Parents change the phone number they log in with. The password is asked, except after signing in with Google or Telegram. */
class AccountPhoneController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $customer = $request->user('customer');
        $data = $request->validate([
            'phone' => $customer->phoneRules(),
            'current_password' => $request->session()->has('customer_provider') ? ['nullable'] : ['required', 'string', 'current_password:customer'],
        ], ['current_password.current_password' => 'This is not your current password.']);

        $customer->changePhone(CambodianPhone::normalize($data['phone']));

        return back();
    }
}

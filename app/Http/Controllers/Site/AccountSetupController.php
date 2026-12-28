<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Support\CambodianPhone;
use App\Support\Notify;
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
    public function show(): Response|RedirectResponse
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer) {
            return redirect()->route('sign-in');
        }
        if ($customer->isSetUp()) {
            return redirect()->route('account');
        }

        return Inertia::render('account-setup', ['phone' => CambodianPhone::normalize($customer->contact)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer || $customer->isSetUp()) {
            return redirect()->route($customer ? 'account' : 'sign-in');
        }

        $data = $request->validate([
            'phone' => $customer->phoneRules(canClaim: true),
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ], [
            'password.confirmed' => 'The two passwords do not match.',
            'password.min' => 'Use at least 8 characters.',
        ]);

        $phone = CambodianPhone::normalize($data['phone']);
        if ($waiting = Customer::waitingFor($phone)) {
            $waiting->claimBy($customer);
            $customer = $waiting;
            Auth::guard('customer')->login($customer, remember: true);
            Notify::accountClaimed($customer);
        }
        $customer->update(['password' => $data['password']]);
        $customer->changePhone($phone);
        $customer->connectBookings();

        return redirect($request->session()->pull('setup_next') ?? route('account'));
    }
}

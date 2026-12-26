<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Support\SocialSignIn;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Admin: swimmers who signed up with Google or Telegram. They create their own accounts. */
class CustomerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('dashboard/customers', [
            'customers' => Customer::withCount('bookings')->latest()->paginate(25)
                ->through(fn (Customer $c) => [
                    ...$c->only(['id', 'name', 'email', 'contact', 'provider']),
                    'bookings' => $c->bookings_count,
                    'joined' => $c->created_at->format('Y-m-d'),
                ]),
            'providers' => collect(SocialSignIn::PROVIDERS)->keys()->map(fn (string $provider) => [
                'id' => $provider, 'isReady' => SocialSignIn::isReady($provider), 'callback' => route('customer.callback', $provider),
            ]),
        ]);
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return back()->with('success', 'User account deleted. Their bookings are kept.');
    }
}

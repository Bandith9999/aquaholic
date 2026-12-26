<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Swimmer;
use App\Support\SocialSignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * User accounts (made by signing up with Google or Telegram) and each one's swimmers.
 * Admins see everyone and delete accounts; a coach sees the users they have lessons with.
 */
class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        return Inertia::render('dashboard/customers', [
            'customers' => Customer::withCount('bookings')
                ->with(['swimmers' => fn ($q) => $q->orderByDesc('is_owner')->orderBy('name')])
                ->when(! $isAdmin, fn ($q) => $q->whereHas('bookings', fn ($b) => $b->where('coach_id', $user->coach_id ?? 0)))
                ->latest()->latest('id')->paginate(25)
                ->through(fn (Customer $c) => [
                    ...$c->only(['id', 'name', 'contact']),
                    'swimmers' => $c->swimmers->map->toFormArray(),
                    ...($isAdmin ? [
                        ...$c->only(['email', 'provider']),
                        'bookings' => $c->bookings_count,
                        'joined' => $c->created_at->format('Y-m-d'),
                    ] : []),
                ]),
            'levels' => Swimmer::LEVELS,
            'providers' => $isAdmin ? collect(SocialSignIn::PROVIDERS)->keys()->map(fn (string $provider) => [
                'id' => $provider, 'isReady' => SocialSignIn::isReady($provider), 'callback' => route('customer.callback', $provider),
            ]) : [],
        ]);
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return back()->with('success', 'User account deleted. Their bookings are kept.');
    }
}

<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Swimmer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Users and their swimmers. Admins see everyone; a coach sees the users they have lessons with. */
class SwimmerController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('dashboard/swimmers', [
            'customers' => Customer::with(['swimmers' => fn ($q) => $q->orderByDesc('is_owner')->orderBy('name')])
                ->when(! $user->isAdmin(), fn ($q) => $q->whereHas('bookings', fn ($b) => $b->where('coach_id', $user->coach_id ?? 0)))
                ->orderBy('name')->orderBy('id')->paginate(25)
                ->through(fn (Customer $c) => [
                    ...$c->only(['id', 'name', 'contact']),
                    'swimmers' => $c->swimmers->map->toFormArray(),
                ]),
            'levels' => Swimmer::LEVELS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = Customer::find($request->integer('customer'));
        if (! $customer) {
            throw ValidationException::withMessages(['customer' => 'Choose a user account.']);
        }
        Gate::authorize('create', [Swimmer::class, $customer]);
        $customer->swimmers()->create($request->validate(Swimmer::rules($customer)));

        return back()->with('success', 'Swimmer added.');
    }

    public function update(Request $request, Swimmer $swimmer): RedirectResponse
    {
        Gate::authorize('update', $swimmer);
        $swimmer->update($request->validate(Swimmer::rules($swimmer->customer, $swimmer)));

        return back()->with('success', 'Swimmer saved.');
    }

    public function destroy(Swimmer $swimmer): RedirectResponse
    {
        Gate::authorize('delete', $swimmer);
        $swimmer->delete();

        return back()->with('success', 'Swimmer deleted.');
    }
}

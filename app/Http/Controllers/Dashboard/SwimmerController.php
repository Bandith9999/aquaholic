<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Swimmer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Staff add and change a user account's swimmers. They are listed on the User accounts page (CustomerController). */
class SwimmerController extends Controller
{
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

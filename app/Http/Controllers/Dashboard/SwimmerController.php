<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Swimmer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Admins add and change a user account's swimmers. They are listed on the User accounts page (CustomerController). */
class SwimmerController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $customer = Customer::find($request->integer('customer'));
        if (! $customer) {
            throw ValidationException::withMessages(['customer' => 'Choose a user account.']);
        }
        $customer->swimmers()->create($request->validate(Swimmer::rules($customer)));

        return back()->with('success', 'Swimmer added.');
    }

    public function update(Request $request, Swimmer $swimmer): RedirectResponse
    {
        $swimmer->update($request->validate(Swimmer::rules($swimmer->customer, $swimmer)));

        return back()->with('success', 'Swimmer saved.');
    }

    /** One step forward or back. Coaches do this in the lesson report (BookingReportController). */
    public function step(Request $request, Swimmer $swimmer): RedirectResponse
    {
        $data = $request->validate(['level' => ['required', Rule::in(array_filter([$swimmer->levelAfter(), $swimmer->levelAfter(-1)]))]]);

        $swimmer->moveTo($data['level']);

        return back()->with('success', $swimmer->name.' is now at: '.$data['level'].'.');
    }

    public function destroy(Swimmer $swimmer): RedirectResponse
    {
        $swimmer->delete();

        return back()->with('success', 'Swimmer deleted.');
    }
}

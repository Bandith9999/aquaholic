<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Swimmer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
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

    /** One step forward or back. A coach does this once their latest session with the swimmer is marked as done. */
    public function step(Request $request, Swimmer $swimmer): RedirectResponse
    {
        Gate::authorize('update', $swimmer);
        $data = $request->validate(['level' => ['required', Rule::in(array_filter([$swimmer->levelAfter(), $swimmer->levelAfter(-1)]))]]);

        if (! $request->user()->isAdmin()) {
            $latest = $swimmer->bookings()->where('coach_id', $request->user()->coach_id)->whereIn('status', ['confirmed', 'done'])
                ->latest('date')->latest('start_time')->get()->first(fn (Booking $booking) => $booking->endsAt()->isPast());
            if ($latest?->status !== 'done') {
                throw ValidationException::withMessages(['level' => 'Mark the latest session as done first.']);
            }
        }
        $swimmer->moveTo($data['level']);

        return back()->with('success', $swimmer->name.' is now at: '.$data['level'].'.');
    }

    public function destroy(Swimmer $swimmer): RedirectResponse
    {
        Gate::authorize('delete', $swimmer);
        $swimmer->delete();

        return back()->with('success', 'Swimmer deleted.');
    }
}

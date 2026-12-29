<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Swimmer;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Admins add and change a parent account's swimmers. They are listed on the Parent accounts page (CustomerController). */
class SwimmerController extends Controller
{
    private const MOST_FOUND = 8;

    /**
     * Swimmers whose first or other names start with these letters, with what their next booking is likely to need.
     * Coaches find the ones they have lessons with.
     */
    public function find(Request $request): JsonResponse
    {
        Gate::authorize('create', Booking::class);
        $user = $request->user();
        $name = addcslashes(trim($request->string('name')->limit(120, '')->toString()), '%_\\');
        if ($name === '') {
            return response()->json([]);
        }
        $found = Swimmer::with('customer')->knownBy($user)
            ->where(fn (Builder $q) => $q->where('name', 'like', $name.'%')->orWhere('name', 'like', '% '.$name.'%'))
            ->when($request->boolean('free'), fn (Builder $q) => $q->whereNull('customer_id'))
            ->where(fn (Builder $q) => $q->whereNull('customer_id')->orWhereRelation('customer', 'disabled_at', null))
            ->orderBy('name')->limit(self::MOST_FOUND)->get();

        return response()->json($found->map(function (Swimmer $swimmer) use ($user) {
            $last = $swimmer->bookings()->with(['lessonType', 'coach'])->where('status', '!=', 'cancelled')
                ->when(! $user->isAdmin(), fn (Builder $q) => $q->where('coach_id', $user->coach_id))->latest('id')->first();

            return [
                'id' => $swimmer->id, 'name' => $swimmer->name, 'age' => $swimmer->age ?? $last?->swimmer_age, 'parent' => $swimmer->is_owner ? null : $swimmer->customer?->name,
                'contact' => $swimmer->customer ? $swimmer->customer->phone ?? $swimmer->customer->contact : $swimmer->contact,
                'lesson' => $last?->lessonType?->slug, 'length' => $last?->length, 'location' => $last?->location, 'coach' => $last?->coach?->slug,
            ];
        }));
    }

    /** Adds a swimmer who was booked by hand to a parent account, with their lessons. */
    public function join(Request $request, Swimmer $swimmer): RedirectResponse
    {
        $data = $request->validate(['customer' => ['required', 'integer', Rule::exists('customers', 'id')]]);
        if ($swimmer->customer_id !== null) {
            throw ValidationException::withMessages(['swimmer' => 'This swimmer already has a parent account.']);
        }
        $swimmer = $swimmer->joinAccount(Customer::findOrFail($data['customer']));

        return back()->with('success', $swimmer->name.' added, with all lessons.');
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = Customer::find($request->integer('customer'));
        if (! $customer) {
            throw ValidationException::withMessages(['customer' => 'Choose a parent account.']);
        }
        $data = $request->validate([...Swimmer::rules($customer), 'booked_as' => ['nullable', 'string', 'max:120']]);
        $swimmer = $customer->swimmers()->create(Arr::except($data, 'booked_as'));
        // lessons the parent booked for this new swimmer go on their record
        $customer->bookings()->whereNull('swimmer_id')->whereIn('swimmer_name', array_filter([$swimmer->name, $data['booked_as'] ?? null]))
            ->update(['swimmer_id' => $swimmer->id]);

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

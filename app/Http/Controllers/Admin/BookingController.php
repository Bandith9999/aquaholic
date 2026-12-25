<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Coach;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Admin: booking requests. Confirming one blocks that coach's time on the booking page. */
class BookingController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->query('status', 'upcoming');

        $bookings = Booking::with(['lessonType', 'coach'])
            ->when($status === 'upcoming', fn ($q) => $q->whereIn('status', ['pending', 'confirmed'])->whereDate('date', '>=', today()))
            ->when(in_array($status, Booking::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->orderBy('date', $status === 'upcoming' ? 'asc' : 'desc')->orderBy('start_time')
            ->paginate(25)->withQueryString()
            ->through(fn (Booking $b) => [
                'id' => $b->id, 'ref' => $b->ref, 'status' => $b->status,
                'date' => $b->date->format('Y-m-d'), 'start' => substr($b->start_time, 0, 5), 'length' => $b->length,
                'lesson' => $b->lessonType ? $b->lessonType->name.' '.$b->lessonType->ratio : '',
                'coach' => $b->coach?->slug, 'coachName' => $b->coach?->name,
                'customer' => $b->customer_name, 'contact' => $b->contact, 'age' => $b->swimmer_age, 'notes' => $b->notes,
            ]);

        return Inertia::render('dashboard/bookings', [
            'bookings' => $bookings,
            'status' => $status,
            'coaches' => Coach::orderBy('name')->get(['slug', 'name']),
        ]);
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Booking::STATUSES)],
            'coach' => ['nullable', Rule::exists('coaches', 'slug'), Rule::requiredIf($request->input('status') === 'confirmed')],
        ], ['coach.required' => 'Choose a coach before confirming.']);

        $booking->update([
            'status' => $data['status'],
            'coach_id' => $data['coach'] ? Coach::where('slug', $data['coach'])->value('id') : $booking->coach_id,
        ]);

        return back()->with('success', 'Booking '.$booking->ref.' updated.');
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        $booking->delete();

        return back()->with('success', 'Booking deleted.');
    }
}

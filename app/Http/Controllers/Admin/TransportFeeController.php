<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Admin: what the club pays coaches for getting to their lessons. It is part of their balance (CoachPay). */
class TransportFeeController extends Controller
{
    /** Finished lessons: those that wait for a fee, or the ones where it is chosen ("No" too). */
    public function index(Request $request): Response|RedirectResponse
    {
        $isSet = $request->query('show') === 'done';
        $lessons = Booking::withTransport()->with(['coach', 'swimmer'])->whereNull('transport_fee', not: $isSet)
            ->orderByDesc('date')->orderByDesc('start_time')->orderByDesc('id')->paginate(25)->withQueryString();
        if ($lessons->isEmpty() && $lessons->currentPage() > 1) { // the last lesson of the last page was just done
            return redirect($lessons->url($lessons->lastPage()));
        }

        return Inertia::render('dashboard/transport', [
            'show' => $isSet ? 'done' : 'waiting',
            'waiting' => Booking::withTransport()->whereNull('transport_fee')->count(),
            'fees' => Booking::TRANSPORT_FEES,
            'lessons' => $lessons->through(fn (Booking $lesson) => [
                'id' => $lesson->id, 'date' => $lesson->date->format('Y-m-d'), 'start' => substr($lesson->start_time, 0, 5), 'length' => $lesson->length,
                'swimmer' => $lesson->swimmerName(), 'coach' => $lesson->coach->name, 'location' => $lesson->location, 'placeName' => $lesson->place_name,
                'fee' => $lesson->transport_fee,
            ]),
        ]);
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['fee' => ['required', 'integer', Rule::in(Booking::TRANSPORT_FEES)]]);
        if (Booking::withTransport()->whereKey($booking->id)->doesntExist()) {
            throw ValidationException::withMessages(['fee' => 'Only a finished lesson can have a transportation fee.']);
        }
        $booking->forceFill(['transport_fee' => (int) $data['fee']])->save();

        return back();
    }
}

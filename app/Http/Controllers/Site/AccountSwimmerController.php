<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Swimmer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A signed-in user sees each swimmer's step, next lesson and past lessons with the coach's notes an admin approved.
 * Only admins and coaches change them (Dashboard\SwimmerController). Staff notes are never sent.
 */
class AccountSwimmerController extends Controller
{
    public function __invoke(): Response|RedirectResponse
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer) {
            return redirect()->route('sign-in');
        }

        return Inertia::render('account-swimmers', [
            'levels' => Swimmer::LEVELS,
            'swimmers' => $customer->swimmers()->orderByDesc('is_owner')->orderBy('name')
                ->with(['bookings' => fn ($query) => $query->with(['lessonType', 'coach'])->whereIn('status', ['confirmed', 'done'])
                    ->orderByDesc('date')->orderByDesc('start_time')->limit(200)])->get()
                ->map(fn (Swimmer $s) => [
                    'id' => $s->id, 'name' => $s->name, 'isMe' => $s->is_owner, 'level' => $s->level(),
                    'next' => ($next = $s->bookings->last(fn (Booking $b) => $b->status === 'confirmed' && ! $b->endsAt()->isPast())) ? $this->lesson($next) : null,
                    'lessons' => $s->bookings->where('status', 'done')->map(fn (Booking $b) => $this->lesson($b))->values(),
                ]),
        ]);
    }

    /** @return array<string, mixed> */
    private function lesson(Booking $booking): array
    {
        return [
            'ref' => $booking->ref, 'date' => $booking->date->format('Y-m-d'), 'start' => substr($booking->start_time, 0, 5), 'length' => $booking->length,
            'lesson' => $booking->lessonType ? $booking->lessonType->name.' '.$booking->lessonType->ratio : '',
            'coach' => $booking->coach?->name,
            'note' => $booking->noteStatus() === 'approved' ? $booking->report_note : null,
        ];
    }
}

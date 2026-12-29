<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Support\TelegramBot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/** A signed-in swimmer's own page with the lessons they booked. */
class AccountController extends Controller
{
    public function __invoke(): Response|RedirectResponse
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer) {
            return redirect()->route('sign-in');
        }

        return Inertia::render('account', [
            'telegram' => fn () => TelegramBot::status($customer),
            'bookings' => fn () => $customer->bookings()->with(['lessonType', 'coach', 'swimmer', 'payment'])
                ->orderByDesc('date')->orderByDesc('start_time')->limit(100)->get()
                ->map(fn (Booking $b) => [
                    'ref' => $b->ref, 'swimmer' => $b->swimmerName(), 'isMe' => (bool) $b->swimmer?->is_owner, 'status' => $b->status, 'date' => $b->date->format('Y-m-d'),
                    'start' => substr($b->start_time, 0, 5), 'length' => $b->length, 'endsAt' => $b->endsAt()->toIso8601String(),
                    'lesson' => $b->lessonType ? $b->lessonType->name.' '.$b->lessonType->ratio : '',
                    'coach' => $b->coach?->name, 'location' => $b->location, 'placeName' => $b->place_name,
                    'age' => $b->swimmer_age, 'contact' => $b->contact, 'notes' => $b->notes,
                    'payment' => $b->startsAt()->isPast() ? null : $b->toPay(),
                    'receipt' => $b->payment?->setRelation('booking', $b)->toReceipt(),
                    'note' => $b->noteStatus() === 'approved' ? $b->report_note : null,
                ]),
        ]);
    }
}

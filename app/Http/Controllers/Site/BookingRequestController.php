<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Coach;
use App\Models\LessonType;
use App\Models\SessionLength;
use App\Support\Notify;
use App\Support\OpenTimes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Books a lesson for a signed-in parent. It waits for their payment (BookingPaymentController) and does not take the coach's
 * time before that. When someone else has just taken the time, nothing is saved (409) and the booking page asks for another.
 */
class BookingRequestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $customer = Auth::guard('customer')->user();
        // one of their own swimmers, themselves, or a new one by name
        $swimmer = $customer->swimmers()->find($request->integer('swimmer'));
        $isForMe = ! $swimmer && $request->boolean('for_me');
        $data = $request->validate([
            'ref' => ['required', 'string', 'max:20', 'regex:/^AQ-\d{6}-[A-Z0-9]{3}$/', 'unique:bookings,ref'],
            'lesson_type' => ['required', 'string', Rule::exists('lesson_types', 'slug')->withoutTrashed()],
            'length' => ['required', 'integer', Rule::in(SessionLength::minutes())],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start' => ['required', 'date_format:H:i'],
            'coach' => ['required', 'string', Rule::exists('coaches', 'slug')],
            'name' => ['required', 'string', 'max:120'],
            'contact' => ['required', 'string', 'max:120'],
            'swimmer_age' => ['nullable', 'string', 'max:60'],
            'swimmer_name' => [Rule::requiredIf(! $swimmer && ! $isForMe), 'nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $coach = Coach::firstWhere('slug', $data['coach']);
        $booking = DB::transaction(function () use ($data, $coach, $customer, $swimmer, $isForMe) {
            $lessonType = LessonType::firstWhere('slug', $data['lesson_type']);
            // sent again before paying: the same booking with the newest details
            $same = $customer->bookings()->where('status', 'unpaid')->where('coach_id', $coach->id)->whereDate('date', $data['date'])
                ->where('start_time', $data['start'])->where('length', $data['length'])->where('lesson_type_id', $lessonType->id)->lockForUpdate()->first();
            $booking = ($same ?? new Booking(['ref' => $data['ref']]))->fill([
                'lesson_type_id' => $lessonType->id,
                'coach_id' => $coach->id,
                'customer_id' => $customer->id,
                'date' => $data['date'],
                'start_time' => $data['start'],
                'length' => $data['length'],
                'status' => 'unpaid',
                'customer_name' => $data['name'],
                'contact' => $data['contact'],
                'notes' => $data['notes'] ?? null,
            ]);
            if (! OpenTimes::isOpen($booking, $coach)) { // first: it locks the coach
                return null;
            }
            $booking->price ??= $lessonType->totalFor((int) $data['length']);
            if (! (float) $booking->price) { // nothing to pay
                $booking->status = 'confirmed';
            }
            if ($isForMe) {
                $swimmer = $customer->ownSwimmer($data['name'], $data['swimmer_age'] ?? null);
            }
            $swimmer ??= $customer->swimmers()->where('name', $data['swimmer_name'])->first(); // typed, but already on the account
            $booking->fill([
                'swimmer_id' => $swimmer?->id,
                'swimmer_name' => $swimmer ? null : $data['swimmer_name'],
                'swimmer_age' => $swimmer?->age ?? $data['swimmer_age'] ?? null,
            ])->save();

            return $booking;
        }, attempts: 3);
        if (! $booking) {
            return response()->json(['message' => 'This time was just taken. Please choose another time.'], 409);
        }

        $booking->update(['location' => $data['location'] ?? null]); // looks up a map link, so not while the coach is locked
        if (! $customer->phone || ! str_starts_with((string) $customer->contact, '@')) { // a phone number does not replace their Telegram name
            $customer->update(['contact' => $data['contact']]);
        }
        if ($booking->status === 'confirmed') {
            Notify::bookingMade($booking);
        }

        return response()->json(['ref' => $booking->ref, 'coach' => $coach->name, 'payment' => $booking->toPay()], 201);
    }
}

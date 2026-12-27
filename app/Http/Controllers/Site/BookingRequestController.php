<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Coach;
use App\Models\LessonType;
use App\Models\SessionLength;
use App\Support\Notify;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Saves a signed-in user's booking request as "pending". The club confirms it on Telegram, then marks it
 * confirmed in the dashboard, which blocks that coach's time on the booking page.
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
            'coach' => ['nullable', 'string', Rule::exists('coaches', 'slug')],
            'name' => ['required', 'string', 'max:120'],
            'contact' => ['required', 'string', 'max:120'],
            'swimmer_age' => ['nullable', 'string', 'max:60'],
            'swimmer_name' => [Rule::requiredIf(! $swimmer && ! $isForMe), 'nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        if ($isForMe) {
            $swimmer = $customer->ownSwimmer($data['name'], $data['swimmer_age'] ?? null);
        }
        $swimmer ??= $customer->swimmers()->where('name', $data['swimmer_name'])->first(); // typed, but already on the account
        $booking = Booking::create([
            'ref' => $data['ref'],
            'lesson_type_id' => LessonType::where('slug', $data['lesson_type'])->value('id'),
            'coach_id' => $data['coach'] ? Coach::where('slug', $data['coach'])->value('id') : null,
            'customer_id' => $customer->id,
            'swimmer_id' => $swimmer?->id,
            'date' => $data['date'],
            'start_time' => $data['start'],
            'length' => $data['length'],
            'customer_name' => $data['name'],
            'contact' => $data['contact'],
            'swimmer_name' => $swimmer ? null : $data['swimmer_name'],
            'swimmer_age' => $swimmer?->age ?? $data['swimmer_age'] ?? null,
            'location' => $data['location'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        $customer->update(['contact' => $data['contact']]); // filled in for them next time
        Notify::bookingRequested($booking);

        return response()->json(['saved' => true], 201);
    }
}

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
use Illuminate\Validation\Rule;

/**
 * Saves a booking request as "pending". The club confirms it on Telegram, then marks it
 * confirmed in the dashboard, which blocks that coach's time on the booking page.
 */
class BookingRequestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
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
            'location' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $booking = Booking::create([
            'ref' => $data['ref'],
            'lesson_type_id' => LessonType::where('slug', $data['lesson_type'])->value('id'),
            'coach_id' => $data['coach'] ? Coach::where('slug', $data['coach'])->value('id') : null,
            'date' => $data['date'],
            'start_time' => $data['start'],
            'length' => $data['length'],
            'customer_name' => $data['name'],
            'contact' => $data['contact'],
            'swimmer_age' => $data['swimmer_age'] ?? null,
            'location' => $data['location'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        Notify::bookingRequested($booking);

        return response()->json(['saved' => true], 201);
    }
}

<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/** What any coach wrote after the swimmer's earlier lessons, for the coach who gives the next one. */
class SwimmerHistoryController extends Controller
{
    private const MOST = 30;

    public function __invoke(Booking $booking): JsonResponse
    {
        Gate::authorize('viewHistory', $booking);
        $swimmer = $booking->swimmer;
        abort_unless($swimmer !== null, 404);

        return response()->json([
            'level' => $swimmer->level(),
            'staffNote' => $swimmer->notes,
            'lessons' => $swimmer->bookings()->with(['lessonType', 'coach'])->where('status', 'done')->whereKeyNot($booking->id)
                ->latest('date')->latest('start_time')->limit(self::MOST)->get()->map(fn (Booking $lesson) => [
                    'id' => $lesson->id, 'date' => $lesson->date->format('Y-m-d'), 'length' => $lesson->length,
                    'lesson' => trim($lesson->lessonType?->name.' '.$lesson->lessonType?->ratio), 'coach' => $lesson->coach?->name,
                    'note' => $lesson->report_note, 'photos' => $lesson->reportPhotoUrls(),
                ]),
        ]);
    }
}

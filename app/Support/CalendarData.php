<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\CoachTimeOff;
use App\Models\LessonType;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** What the dashboard calendar shows for the week or month asked for: lessons, time off and usual hours. */
class CalendarData
{
    /**
     * Admins see every coach, or the one picked with ?coach=; a coach sees only their own.
     * With $only the calendar is always that coach's (the caller checks access).
     *
     * @return array<string, mixed>
     */
    public static function for(Request $request, ?Coach $only = null): array
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $view = $request->query('view') === 'month' ? 'month' : 'week';
        $date = self::requestedDate($request->query('date'));

        $from = ($view === 'month' ? $date->copy()->startOfMonth() : $date->copy())->startOfWeek(Carbon::MONDAY);
        $to = ($view === 'month' ? $date->copy()->endOfMonth() : $date->copy())->endOfWeek(Carbon::SUNDAY);
        $range = [$from->toDateString(), $to->toDateString()];

        $coaches = $isAdmin
            ? Coach::orderBy('sort_order')->orderBy('id')->get()
            : Coach::whereKey($user->coach_id ?? 0)->get();
        $selected = $only ?? ($isAdmin ? $coaches->firstWhere('slug', $request->query('coach')) : $coaches->first());

        $bookings = Booking::with(['lessonType', 'coach', 'handledBy', 'swimmer', 'customer.swimmers'])
            ->whereIn('status', ['pending', 'confirmed', 'done'])
            ->whereDate('date', '>=', $range[0])->whereDate('date', '<=', $range[1])
            ->when(! $isAdmin || $selected, fn ($q) => $q->where('coach_id', $selected?->id ?? 0))
            ->orderBy('date')->orderBy('start_time')->get();
        Booking::prepareForDashboard($bookings);

        $timeOff = CoachTimeOff::with('coach')
            ->whereDate('date', '>=', $range[0])->whereDate('date', '<=', $range[1])
            ->whereIn('coach_id', $selected ? [$selected->id] : $coaches->modelKeys())
            ->orderBy('date')->orderBy('start_time')->get();

        return [
            'view' => $view,
            'date' => $date->toDateString(),
            'today' => now(Booking::TIMEZONE)->toDateString(),
            'from' => $range[0],
            'to' => $range[1],
            'coaches' => $coaches->map->only(['slug', 'name', 'role', 'photo', 'face'])->values(),
            ...LessonType::bookingChoices(),
            'selected' => $selected?->slug,
            'bookings' => $bookings->map(fn (Booking $b) => $b->toDashboardArray($isAdmin)),
            'timeOff' => $timeOff->map(fn (CoachTimeOff $o) => [
                'id' => $o->id, 'date' => $o->date->format('Y-m-d'), 'coach' => $o->coach->slug, 'coachName' => $o->coach->name,
                'start' => $o->start_time ? substr($o->start_time, 0, 5) : null,
                'end' => $o->end_time ? substr($o->end_time, 0, 5) : null,
                'reason' => $o->reason,
            ]),
            // usual hours are only shown for one coach at a time
            'hours' => $selected ? $selected->availabilities->map(fn ($a) => [
                'weekday' => $a->weekday, 'start' => substr($a->start_time, 0, 5), 'end' => substr($a->end_time, 0, 5),
            ]) : [],
        ];
    }

    /** The day asked for as Y-m-d; today when it is missing or not a real date. */
    private static function requestedDate(mixed $value): Carbon
    {
        if (is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return Carbon::parse($value);
        }

        return Carbon::parse(now(Booking::TIMEZONE)->toDateString());
    }
}

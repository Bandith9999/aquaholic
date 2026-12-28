<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\CoachTimeOff;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Whether a lesson can be booked from the website without asking anyone: inside a coach's weekly hours, not in their
 * time off, and not at the same time as another lesson. The booking page shows the same times (components/booking.jsx).
 */
class OpenTimes
{
    /** From this many swimmers, a lesson is shared by different families until it is full. Smaller ones are private. */
    public const SHARED_FROM = 3;

    /** Whether this coach can give the lesson. Call it in a transaction: it locks the coach, so two parents can't get the same time. */
    public static function isOpen(Booking $lesson, Coach $coach): bool
    {
        $coach = Coach::whereKey($coach->id)->where('is_active', true)->lockForUpdate()->first();
        if (! $coach || ! self::isBookable($lesson)) {
            return false;
        }

        return self::isFree($coach, $lesson, $coach->bookings()->whereIn('status', ['confirmed', 'done'])->whereDate('date', $lesson->date)->get());
    }

    /** Not too soon and not too far ahead. */
    private static function isBookable(Booking $lesson): bool
    {
        $settings = config('aquaholic.booking');

        return $lesson->startsAt()->gte(now()->addHours($settings['min_notice_hours']))
            && $lesson->startsAt()->lte(now(Booking::TIMEZONE)->addDays($settings['days_ahead'])->endOfDay());
    }

    /** @param  Collection<int, Booking>  $lessons  of this coach on that day */
    private static function isFree(Coach $coach, Booking $lesson, Collection $lessons): bool
    {
        [$start, $end] = [$lesson->startsAt(), $lesson->endsAt()];
        $at = fn (string $time): Carbon => Carbon::parse($lesson->date->format('Y-m-d').' '.$time, Booking::TIMEZONE);

        $isInHours = $coach->availabilities->where('weekday', strtolower($start->format('D')))
            ->contains(fn ($hours) => $at($hours->start_time)->lte($start) && $at($hours->end_time)->gte($end));
        $isAway = $coach->timeOffs()->whereDate('date', $lesson->date)->get()->contains(fn (CoachTimeOff $off) => $off->start_time === null
            || ($at($off->start_time)->lt($end) && $at($off->end_time)->gt($start)));
        if (! $isInHours || $isAway) {
            return false;
        }

        $atThatTime = $lessons->filter(fn (Booking $other) => $other->startsAt()->lt($end) && $other->endsAt()->gt($start));
        $together = self::together($lesson, $lessons);

        return $atThatTime->count() === $together->count() && ($together->isEmpty() || $together->count() < $lesson->lessonType->places());
    }

    /**
     * The swimmers already in the group lesson this one would join.
     *
     * @param  Collection<int, Booking>  $lessons
     * @return Collection<int, Booking>
     */
    private static function together(Booking $lesson, Collection $lessons): Collection
    {
        return $lesson->lessonType->places() < self::SHARED_FROM ? collect() : $lessons->filter(fn (Booking $other) => $other->lesson_type_id === $lesson->lesson_type_id
            && $other->length === $lesson->length && $other->startsAt()->equalTo($lesson->startsAt()));
    }
}

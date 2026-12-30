<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\CoachPayment;
use App\Models\SessionLength;
use Illuminate\Support\Collection;

/** What coaches earn. Balance = the pay of their done lessons and their transportation fees, minus the payments made to them. */
class CoachPay
{
    /**
     * Called when a lesson is marked as done, reopened or deleted. The pay is fixed when the lesson is done, at the
     * rate of the lesson's day, so a new rate never changes old lessons. Swimmers who share a group lesson are one session: one booking carries
     * the pay and the others carry 0.
     */
    public static function settle(Booking $booking): void
    {
        $held = $booking->exists ? Booking::whereKey($booking->id)->value('coach_pay') : $booking->coach_pay;
        $isDone = $booking->exists && $booking->status === 'done';
        if (! $isDone && $held === null) {
            return;
        }
        if (! $isDone && $booking->exists) {
            Booking::whereKey($booking->id)->update(['coach_pay' => null]);
        }

        // a reopened lesson can get another coach in the same step, so look where it was
        $coach = Coach::find($isDone ? $booking->coach_id : $booking->getRawOriginal('coach_id') ?? $booking->coach_id);
        $session = $coach ? Booking::where('coach_id', $coach->id)->where('status', 'done')->whereDate('date', $booking->date)
            ->where('start_time', $booking->start_time)->where('length', $booking->length)->where('lesson_type_id', $booking->lesson_type_id)
            ->orderBy('id')->get() : collect();
        $carrier = $session->first(fn (Booking $b) => $b->coach_pay > 0) ?? $session->first();
        $amount = $carrier?->coach_pay > 0 ? $carrier->coach_pay : ($held > 0 ? $held : $coach?->payFor($booking->length, $booking->date->format('Y-m-d')));
        if (! $carrier || $amount === null) {
            return;
        }
        foreach ($session as $lesson) {
            Booking::whereKey($lesson->id)->update(['coach_pay' => $lesson->is($carrier) ? $amount : 0]);
        }
    }

    /** Lessons done before the coach had a rate for their length get it now. */
    public static function fillMissing(Coach $coach): void
    {
        $coach->bookings()->where('status', 'done')->whereNull('coach_pay')->get()->each(fn (Booking $b) => self::settle($b));
    }

    /**
     * The lengths a rate can be set for: those on the Pricing page, and any other this coach has done.
     *
     * @return list<int>
     */
    public static function lengths(Coach $coach): array
    {
        return $coach->bookings()->where('status', 'done')->distinct()->pluck('length')->merge(SessionLength::minutes())
            ->map(fn ($minutes) => (int) $minutes)->unique()->sort()->values()->all();
    }

    public static function balance(Coach $coach): float
    {
        return self::totals([$coach->id])[$coach->id]['balance'];
    }

    /**
     * @param  array<int, int>  $coachIds
     * @return Collection<int, array{earned: float, paid: float, balance: float, withoutRate: int}> by coach id
     */
    public static function totals(array $coachIds): Collection
    {
        $lessons = Booking::whereIn('coach_id', $coachIds)->where('status', 'done');
        $earned = (clone $lessons)->groupBy('coach_id')->selectRaw('coach_id, sum(coach_pay) as total')->pluck('total', 'coach_id');
        $transport = Booking::withTransport()->whereIn('coach_id', $coachIds)->groupBy('coach_id')->selectRaw('coach_id, sum(transport_fee) as total')->pluck('total', 'coach_id');
        $withoutRate = (clone $lessons)->whereNull('coach_pay')->groupBy('coach_id')->selectRaw('coach_id, count(*) as total')->pluck('total', 'coach_id');
        $paid = CoachPayment::whereIn('coach_id', $coachIds)->whereNull('cancelled_at')->groupBy('coach_id')->selectRaw('coach_id, sum(amount) as total')->pluck('total', 'coach_id');

        return collect($coachIds)->mapWithKeys(fn (int $id) => [$id => [
            'earned' => round(($earned[$id] ?? 0) + ($transport[$id] ?? 0), 2),
            'paid' => round((float) ($paid[$id] ?? 0), 2),
            'balance' => round(($earned[$id] ?? 0) + ($transport[$id] ?? 0) - ($paid[$id] ?? 0), 2),
            'withoutRate' => (int) ($withoutRate[$id] ?? 0),
        ]]);
    }
}

<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\CoachPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The club's money from done lessons. Earned: the full price of each booked lesson, for all its swimmers.
 * Coach pay: what the coaches earned for the same lessons, paid out or not. Transport: their transportation fees.
 * Kept: what is left for the club.
 */
class Finance
{
    /** @return Collection<int, object> done lessons with their money, all of them or between two days */
    public static function lessons(?Carbon $from = null, ?Carbon $to = null): Collection
    {
        return Booking::query()->toBase()->where('status', 'done')
            ->when($from, fn ($q) => $q->whereDate('date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('date', '<=', $to->toDateString()))
            ->get(['date', 'start_time', 'length', 'lesson_type_id', 'coach_id', 'price', 'coach_pay', 'transport_fee']);
    }

    /**
     * Swimmers in the same group lesson are one session, and its full price is counted once.
     *
     * @param  Collection<int, object>  $lessons
     * @return array{sessions: int, earned: float, coachPay: float, transport: float, kept: float, withoutPrice: int, withoutRate: int}
     */
    public static function totals(Collection $lessons): array
    {
        $transport = (float) $lessons->whereNotNull('coach_id')->sum('transport_fee');
        $sessions = $lessons->groupBy(fn (object $l) => implode('|', [$l->coach_id, $l->date, $l->start_time, $l->length, $l->lesson_type_id]));
        [$earned, $coachPay] = [round((float) $sessions->sum(fn (Collection $swimmers) => (float) $swimmers->max('price')), 2), round((float) $lessons->sum('coach_pay'), 2)];

        return [
            'sessions' => $sessions->count(),
            'earned' => $earned,
            'coachPay' => $coachPay,
            'transport' => $transport,
            'kept' => round($earned - $coachPay - $transport, 2),
            'withoutPrice' => $lessons->whereNull('price')->count(),
            'withoutRate' => $lessons->whereNull('coach_pay')->whereNotNull('coach_id')->count(),
        ];
    }

    /** Money really paid out to coaches, by the day it was paid. */
    public static function paidOut(?Carbon $from = null, ?Carbon $to = null): float
    {
        return round((float) CoachPayment::whereNull('cancelled_at')
            ->when($from, fn ($q) => $q->whereDate('paid_on', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('paid_on', '<=', $to->toDateString()))->sum('amount'), 2);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Coach;
use App\Models\LessonType;
use App\Support\CoachPay;
use App\Support\Finance;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/** Admin: what the club earned, what goes to the coaches and what is left, for a month, a year or all time. */
class FinanceController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $view = in_array($request->query('view'), ['year', 'all'], true) ? $request->query('view') : 'month';
        $month = $this->requestedMonth($request->query('month'));
        [$from, $to] = match ($view) {
            'month' => [$month->copy(), $month->copy()->endOfMonth()],
            'year' => [$month->copy()->startOfYear(), $month->copy()->endOfYear()],
            'all' => [null, null],
        };

        $lessons = Finance::lessons($from, $to);
        $coaches = Coach::orderBy('sort_order')->orderBy('id')->get(['id', 'slug', 'name', 'photo', 'face']);
        $types = LessonType::withTrashed()->orderBy('sort_order')->get(['id', 'name', 'ratio']);

        return Inertia::render('dashboard/finance', [
            'view' => $view,
            'month' => $month->format('Y-m'),
            'thisMonth' => now(Booking::TIMEZONE)->format('Y-m'),
            'totals' => [
                ...Finance::totals($lessons),
                'paidOut' => Finance::paidOut($from, $to),
                'toPay' => round(CoachPay::totals($coaches->modelKeys())->sum(fn (array $c) => max(0, $c['balance'])), 2), // now, whatever the period
            ],
            'periods' => $view === 'all'
                ? $this->grouped($lessons, 4)
                : $this->grouped($view === 'year' ? $lessons : Finance::lessons($month->copy()->startOfYear(), $month->copy()->endOfYear()), 7),
            'coaches' => $lessons->groupBy('coach_id')->map(fn (Collection $rows, $id) => [
                'coach' => $coaches->find($id)?->only(['slug', 'name', 'photo', 'face']), ...Finance::totals($rows),
            ])->sortByDesc('earned')->values(),
            'lessonTypes' => $types->filter(fn (LessonType $t) => $lessons->contains('lesson_type_id', $t->id))->map(fn (LessonType $t) => [
                'name' => trim($t->name.' '.$t->ratio), ...Finance::totals($lessons->where('lesson_type_id', $t->id)),
            ])->values(),
        ]);
    }

    /**
     * Newest first, by month (7 letters of the date: 2026-12) or by year (4).
     *
     * @param  Collection<int, object>  $lessons
     * @return Collection<int, array<string, mixed>>
     */
    private function grouped(Collection $lessons, int $letters): Collection
    {
        return $lessons->groupBy(fn (object $l) => substr($l->date, 0, $letters))->sortKeysDesc()
            ->map(fn (Collection $rows, $period) => ['period' => (string) $period, ...Finance::totals($rows)])->values();
    }

    /** The month asked for as Y-m; this month when it is missing or not real. */
    private function requestedMonth(mixed $value): Carbon
    {
        $isMonth = is_string($value) && preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $value);

        return Carbon::parse(($isMonth ? $value : now(Booking::TIMEZONE)->format('Y-m')).'-01');
    }
}

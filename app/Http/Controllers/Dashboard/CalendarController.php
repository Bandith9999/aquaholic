<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Coach;
use App\Support\CalendarData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Lessons and time off of every coach, by week or month, for admins; with one coach picked, their weekly hours and time off too. A coach's own calendar is on their schedule page. */
class CalendarController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && $user->coach) {
            return redirect()->route('dashboard.coaches.schedule', ['coach' => $user->coach, ...$request->only(['date', 'view'])]);
        }

        $calendar = CalendarData::for($request);
        $coach = $user->isAdmin() && $calendar['selected'] ? Coach::firstWhere('slug', $calendar['selected']) : null;

        return Inertia::render('dashboard/calendar', [
            'calendar' => $calendar,
            'schedule' => $coach?->toScheduleArray(),
        ]);
    }
}

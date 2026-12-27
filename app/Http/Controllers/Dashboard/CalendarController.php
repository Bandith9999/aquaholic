<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Support\CalendarData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Lessons and time off of every coach, by week or month, for admins. A coach's own calendar is on their schedule page. */
class CalendarController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && $user->coach) {
            return redirect()->route('dashboard.coaches.schedule', ['coach' => $user->coach, ...$request->only(['date', 'view'])]);
        }

        return Inertia::render('dashboard/calendar', CalendarData::for($request));
    }
}

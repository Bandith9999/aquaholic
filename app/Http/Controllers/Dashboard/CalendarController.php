<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Support\CalendarData;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Lessons and time off by week or month. Admins see every coach; a coach sees only their own. */
class CalendarController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('dashboard/calendar', CalendarData::for($request));
    }
}

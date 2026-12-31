<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Middleware\CountVisit;
use App\Models\Coach;
use App\Models\SiteVisit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** A visitor opened a coach's profile: count it and answer with the views to show there. */
class CoachViewController extends Controller
{
    public function __invoke(Request $request, Coach $coach): JsonResponse
    {
        abort_unless($coach->is_active, 404);

        $visitor = CountVisit::visitor($request);
        if ($visitor !== null && CountVisit::counts($request)) {
            SiteVisit::record($visitor, SiteVisit::coachPage($coach));
        }

        return response()->json(['views' => SiteVisit::coachViews($coach)]);
    }
}

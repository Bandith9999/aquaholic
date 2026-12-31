<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Who visits the website: one row for each visitor (a random code in their browser), page and day.
 * `page` is a route name (home, coaches, ...), or "coach/{id}" for an opened coach profile. No names, IP addresses or devices.
 */
#[Fillable(['date', 'visitor', 'page', 'hits'])]
class SiteVisit extends Model
{
    public $timestamps = false;

    public static function record(string $visitor, string $page): void
    {
        self::upsert(
            [['date' => now(Booking::TIMEZONE)->toDateString(), 'visitor' => $visitor, 'page' => $page, 'hits' => 1]],
            ['date', 'visitor', 'page'],
            ['hits' => DB::raw('hits + 1')],
        );
    }

    /** The same person counts once a day. */
    public static function coachViews(Coach $coach): int
    {
        return self::where('page', self::coachPage($coach))->count();
    }

    public static function coachPage(Coach $coach): string
    {
        return 'coach/'.$coach->id;
    }
}

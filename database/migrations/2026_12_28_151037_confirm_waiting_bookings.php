<?php

use App\Models\Booking;
use App\Models\Coach;
use App\Support\OpenTimes;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Lessons are now confirmed as soon as they are booked, so the requests still waiting are confirmed too, first come
     * first served: with the coach they asked for, or a free one when they asked for any. When no coach can take one,
     * it stays pending and shows as "Needs a coach".
     */
    public function up(): void
    {
        DB::transaction(fn () => Booking::with(['coach', 'lessonType'])->where('status', 'pending')->orderBy('id')->get()->each(function (Booking $booking): void {
            $coach = $booking->coach ?? Coach::orderBy('sort_order')->get()->first(fn (Coach $coach) => OpenTimes::isOpen($booking, $coach));
            if ($coach && $booking->clashFor($coach) === null) {
                $booking->update(['status' => 'confirmed', 'coach_id' => $coach->id]);
            }
        }));
    }
};

<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\WeeklyBooking;
use App\Support\Notify;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('lessons:repeat')]
#[Description('Book the next weeks of the weekly lessons (every night, routes/console.php)')]
class RepeatWeeklyBookings extends Command
{
    public function handle(): int
    {
        $count = 0;
        foreach (WeeklyBooking::all() as $weekly) {
            [$added, $leftOut] = $weekly->bookAhead();
            $added->each(fn (Booking $lesson) => Notify::coachNeeded($lesson));
            $leftOut->each(fn (Booking $lesson) => Notify::weeklyLeftOut($lesson));
            $count += $added->count();
        }
        $this->info($count.' lessons added.');

        return self::SUCCESS;
    }
}

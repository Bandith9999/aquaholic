<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Support\ParentTelegram;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

#[Signature('lessons:remind')]
#[Description('Remind parents on Telegram about tomorrow\'s lessons (every evening, routes/console.php)')]
class RemindParents extends Command
{
    public function handle(): int
    {
        if (! ParentTelegram::isReady()) {
            return self::SUCCESS;
        }
        $bookings = Booking::with(['customer', 'swimmer', 'coach'])->where('status', 'confirmed')
            ->whereDate('date', now(Booking::TIMEZONE)->addDay()->toDateString())->whereNotNull('customer_id')->orderBy('start_time')->get();

        $sent = 0;
        foreach ($bookings as $booking) {
            // once for each lesson, also when this runs again
            if ($booking->customer?->getsTelegram('reminder') && Cache::add('lesson-reminder:'.$booking->id.':'.$booking->startsAt()->timestamp, true, now()->addDays(2))) {
                $sent += (int) ParentTelegram::send($booking->customer, ParentTelegram::text($booking, 'Reminder: swimming lesson tomorrow'));
            }
        }
        $this->info($sent.' reminders sent.');

        return self::SUCCESS;
    }
}

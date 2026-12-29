<?php

use App\Models\Booking;
use Illuminate\Support\Facades\Schedule;

// needs one cron job on the server, every hour: php artisan schedule:run
Schedule::command('lessons:remind')->dailyAt('18:00')->timezone(Booking::TIMEZONE);
Schedule::command('lessons:repeat')->dailyAt('01:00')->timezone(Booking::TIMEZONE);
Schedule::command('announcements:send')->hourly();

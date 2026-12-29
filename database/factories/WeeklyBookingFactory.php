<?php

namespace Database\Factories;

use App\Models\Coach;
use App\Models\WeeklyBooking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeeklyBooking>
 */
class WeeklyBookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['coach_id' => fn () => Coach::value('id'), 'start_time' => '16:00', 'next_date' => now()->addWeek()->toDateString()];
    }
}

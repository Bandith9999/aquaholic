<?php

namespace Database\Factories;

use App\Models\CoachPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CoachPayment>
 */
class CoachPaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['amount' => 10, 'paid_on' => today(), 'reference' => fake()->numerify('TRX-######')];
    }
}

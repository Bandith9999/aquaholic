<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Swimmer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Swimmer>
 */
class SwimmerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'name' => fake()->firstName(),
            'age' => 8,
            'start_level' => Swimmer::LEVELS[0],
            'current_level' => Swimmer::LEVELS[0],
        ];
    }
}

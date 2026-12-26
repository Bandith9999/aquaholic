<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider' => 'google',
            'provider_id' => fake()->unique()->numerify('####################'),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'last_login_at' => now(),
        ];
    }
}

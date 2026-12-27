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
            'phone' => fake()->unique()->numerify('096#######'),
            'password' => 'password',
            'last_login_at' => now(),
        ];
    }

    /** Added by an admin: the parent has not signed up yet. */
    public function unclaimed(): static
    {
        return $this->state(['provider' => null, 'provider_id' => null, 'email' => null, 'password' => null, 'last_login_at' => null]);
    }

    /** Just signed up: no phone number and password yet. */
    public function notSetUp(): static
    {
        return $this->state(['phone' => null, 'password' => null]);
    }
}

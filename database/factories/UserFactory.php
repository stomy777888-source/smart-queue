<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'clinic_id' => Clinic::factory(),
            'room' => 1,
        ];
    }

    public function manager(): static
    {
        return $this->state(['clinic_id' => null, 'room' => null]);
    }
}

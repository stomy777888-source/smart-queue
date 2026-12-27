<?php

namespace Database\Factories;

use App\Models\Clinic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Clinic>
 */
class ClinicFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'العيون',
            'letter' => fake()->unique()->randomLetter(),
            'location' => 'الدور الأول',
            'color' => '#1b62b5',
        ];
    }

    public function closed(): static
    {
        return $this->state(['is_open' => false]);
    }
}

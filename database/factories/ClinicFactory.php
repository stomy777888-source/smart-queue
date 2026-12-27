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
            'name' => ['ar' => 'العيون', 'en' => 'Eyes', 'ur' => 'آنکھوں کا کلینک'],
            'letter' => fake()->unique()->randomLetter(),
            'location' => ['ar' => 'الدور الأول', 'en' => 'Floor 1', 'ur' => 'پہلی منزل'],
            'color' => '#1b62b5',
        ];
    }

    public function closed(): static
    {
        return $this->state(['is_open' => false]);
    }
}

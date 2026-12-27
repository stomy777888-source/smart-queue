<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'day' => today(),
            'number' => fake()->unique()->numberBetween(1, 999),
        ];
    }
}

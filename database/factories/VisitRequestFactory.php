<?php

namespace Database\Factories;

use App\Enums\TimeSlot;
use App\Models\VisitRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VisitRequest> */
class VisitRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'submission_key' => fake()->uuid(),
            'service' => 'Vaccination',
            'visit_date' => now()->addDay()->toDateString(),
            'time_slot' => TimeSlot::Morning,
            'name' => fake()->name(),
            'phone' => '+2567'.fake()->numerify('########'),
            'notes' => null,
        ];
    }
}

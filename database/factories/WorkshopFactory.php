<?php

namespace Database\Factories;

use App\Models\Workshop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Workshop>
 */
class WorkshopFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->city().' Workshop',
            'active' => true,
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'radius_meters' => fake()->numberBetween(50, 300),
            'tolerance_meters' => fake()->numberBetween(10, 50),
            'requires_location' => true,
        ];
    }
}

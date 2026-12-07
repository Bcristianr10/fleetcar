<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'plate' => fake()->unique()->bothify('???###'),
            'current_km' => fake()->numberBetween(1000, 300000),
            'average_daily_km' => fake()->randomFloat(2, 20, 500),
            'warranty_until_date' => null,
            'warranty_until_km' => null,
        ];
    }
}

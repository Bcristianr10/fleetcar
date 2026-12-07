<?php

namespace Database\Factories;

use App\Enums\ServiceRequestTypeEnum;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceRequest>
 */
class ServiceRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'mechanic_id' => User::factory(),
            'type' => fake()->randomElement(ServiceRequestTypeEnum::cases()),
            'mileage' => fake()->numberBetween(1000, 300000),
            'under_warranty' => false,
            'date' => fake()->dateTimeBetween('-1 year'),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\ExternalService;
use App\Models\ServiceRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExternalService>
 */
class ExternalServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_request_id' => ServiceRequest::factory()->state(['under_warranty' => true]),
            'agency' => fake()->company(),
            'cost' => fake()->randomFloat(2, 10, 5000),
            'date' => fake()->dateTimeBetween('-1 year'),
            'details' => fake()->sentence(),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\ExternalService;
use App\Models\ExternalServiceFile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExternalServiceFile>
 */
class ExternalServiceFileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'external_service_id' => ExternalService::factory(),
            'name' => fake()->word().'.pdf',
            'file_url' => fake()->url(),
            'date' => fake()->dateTimeBetween('-1 year'),
        ];
    }
}

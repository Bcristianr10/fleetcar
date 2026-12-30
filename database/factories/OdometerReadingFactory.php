<?php

namespace Database\Factories;

use App\Enums\OdometerReadingStatusEnum;
use App\Models\OdometerReading;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OdometerReading>
 */
class OdometerReadingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'user_id' => User::factory(),
            'service_request_id' => null,
            'km' => fake()->numberBetween(1000, 300000),
            'hours' => null,
            'photo_url' => null,
            'status' => OdometerReadingStatusEnum::Valid,
            'justification' => null,
            'date' => fake()->dateTimeBetween('-1 year'),
        ];
    }
}

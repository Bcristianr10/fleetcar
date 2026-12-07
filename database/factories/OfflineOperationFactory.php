<?php

namespace Database\Factories;

use App\Enums\OfflineOperationStatusEnum;
use App\Models\OfflineOperation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OfflineOperation>
 */
class OfflineOperationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'uuid' => fake()->uuid(),
            'user_id' => User::factory(),
            'type' => 'start_service',
            'payload' => [],
            'device_date' => fake()->dateTimeBetween('-1 year'),
            'synced_at' => null,
            'status' => OfflineOperationStatusEnum::Pending,
            'details' => null,
        ];
    }
}

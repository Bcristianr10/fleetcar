<?php

namespace Database\Factories;

use App\Enums\LocationActionEnum;
use App\Enums\LocationResultEnum;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderLocationEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceOrderLocationEvent>
 */
class ServiceOrderLocationEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_order_id' => ServiceOrder::factory(),
            'user_id' => User::factory(),
            'pause_id' => null,
            'action' => LocationActionEnum::Start,
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'accuracy_meters' => fake()->randomFloat(2, 1, 30),
            'distance_meters' => fake()->randomFloat(2, 0, 100),
            'result' => LocationResultEnum::Inside,
            'comment' => null,
            'device_date' => fake()->dateTimeBetween('-1 year'),
            'server_date' => fake()->dateTimeBetween('-1 year'),
        ];
    }
}

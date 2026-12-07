<?php

namespace Database\Factories;

use App\Enums\ActivityActionEnum;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'entity' => 'vehicles',
            'entity_id' => Vehicle::factory(),
            'action' => fake()->randomElement(ActivityActionEnum::cases()),
            'old_value' => null,
            'new_value' => null,
            'ip' => fake()->ipv4(),
            'device' => fake()->userAgent(),
            'date' => fake()->dateTimeBetween('-1 year'),
        ];
    }
}

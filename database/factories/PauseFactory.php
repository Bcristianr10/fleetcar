<?php

namespace Database\Factories;

use App\Models\Pause;
use App\Models\ServiceOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pause>
 */
class PauseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_order_id' => ServiceOrder::factory(),
            'reason' => fake()->sentence(),
            'started_at' => fake()->dateTimeBetween('-1 year'),
            'finished_at' => null,
        ];
    }
}

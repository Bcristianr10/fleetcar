<?php

namespace Database\Factories;

use App\Models\MaterialReturn;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialReturn>
 */
class MaterialReturnFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_order_id' => ServiceOrder::factory(),
            'user_id' => User::factory(),
            'reason' => fake()->sentence(),
            'date' => fake()->dateTimeBetween('-1 year'),
        ];
    }
}

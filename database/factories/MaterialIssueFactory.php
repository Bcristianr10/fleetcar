<?php

namespace Database\Factories;

use App\Models\MaterialIssue;
use App\Models\ServiceOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialIssue>
 */
class MaterialIssueFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_order_id' => ServiceOrder::factory(),
            'date' => fake()->dateTimeBetween('-1 year'),
        ];
    }
}

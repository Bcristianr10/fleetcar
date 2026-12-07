<?php

namespace Database\Factories;

use App\Models\JobType;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderLabor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceOrderLabor>
 */
class ServiceOrderLaborFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_order_id' => ServiceOrder::factory(),
            'job_type_id' => JobType::factory(),
            'applied_rate' => fake()->randomFloat(2, 10, 5000),
            'note' => null,
        ];
    }
}

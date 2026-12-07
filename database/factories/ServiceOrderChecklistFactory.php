<?php

namespace Database\Factories;

use App\Models\ChecklistTemplate;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderChecklist;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceOrderChecklist>
 */
class ServiceOrderChecklistFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_order_id' => ServiceOrder::factory(),
            'template_id' => ChecklistTemplate::factory(),
            'completed_by_id' => User::factory(),
            'stage' => fn (array $attributes) => ChecklistTemplate::find($attributes['template_id'])->stage,
            'date' => fake()->dateTimeBetween('-1 year'),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\ChecklistTemplate;
use App\Models\ChecklistTemplateItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChecklistTemplateItem>
 */
class ChecklistTemplateItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'template_id' => ChecklistTemplate::factory(),
            'description' => fake()->sentence(),
            'required' => true,
            'sort_order' => fake()->numberBetween(1, 1000),
        ];
    }
}

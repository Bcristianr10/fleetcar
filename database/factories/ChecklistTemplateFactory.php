<?php

namespace Database\Factories;

use App\Enums\CheckStageEnum;
use App\Models\ChecklistTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChecklistTemplate>
 */
class ChecklistTemplateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'stage' => fake()->randomElement(CheckStageEnum::cases()),
            'active' => true,
        ];
    }
}

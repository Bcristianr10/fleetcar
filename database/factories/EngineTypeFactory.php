<?php

namespace Database\Factories;

use App\Models\EngineType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EngineType>
 */
class EngineTypeFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->company(), 'active' => true];
    }
}

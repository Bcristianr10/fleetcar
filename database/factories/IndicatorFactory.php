<?php

namespace Database\Factories;

use App\Models\Indicator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Indicator>
 */
class IndicatorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'alert_type_id' => null,
            'code' => fake()->unique()->bothify('???-#####'),
            'name' => fake()->words(3, true),
            'unit' => 'minutes',
            'threshold' => fake()->randomFloat(2, 10, 5000),
        ];
    }
}

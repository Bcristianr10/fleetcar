<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Indicator;
use App\Models\IndicatorValue;
use App\Models\Workshop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IndicatorValue>
 */
class IndicatorValueFactory extends Factory
{
    public function definition(): array
    {
        return [
            'indicator_id' => Indicator::factory(),
            'workshop_id' => Workshop::factory(),
            'company_id' => Company::factory(),
            'vehicle_id' => null,
            'period' => fake()->dateTimeBetween('-1 year'),
            'value' => fake()->randomFloat(2, 10, 5000),
        ];
    }
}

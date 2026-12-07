<?php

namespace Database\Factories;

use App\Enums\PartAlertCriterionEnum;
use App\Models\Alert;
use App\Models\MaterialIssueLine;
use App\Models\PartAlert;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PartAlert>
 */
class PartAlertFactory extends Factory
{
    public function definition(): array
    {
        return [
            'alert_id' => Alert::factory(),
            'vehicle_id' => Vehicle::factory(),
            'material_issue_line_id' => MaterialIssueLine::factory(),
            'installed_on' => fake()->dateTimeBetween('-1 year'),
            'base_km' => fake()->numberBetween(1000, 100000),
            'target_km' => fake()->numberBetween(100001, 200000),
            'criterion' => PartAlertCriterionEnum::Mileage,
        ];
    }
}

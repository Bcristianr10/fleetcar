<?php

namespace Database\Factories;

use App\Enums\ReturnConditionEnum;
use App\Models\MaterialIssueLine;
use App\Models\MaterialReturn;
use App\Models\MaterialReturnLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialReturnLine>
 */
class MaterialReturnLineFactory extends Factory
{
    public function definition(): array
    {
        return [
            'material_return_id' => MaterialReturn::factory(),
            'material_issue_line_id' => MaterialIssueLine::factory(),
            'quantity' => fake()->randomFloat(3, 1, 100),
            'status' => fake()->randomElement(ReturnConditionEnum::cases()),
        ];
    }
}

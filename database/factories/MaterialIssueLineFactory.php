<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\MaterialIssue;
use App\Models\MaterialIssueLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialIssueLine>
 */
class MaterialIssueLineFactory extends Factory
{
    public function definition(): array
    {
        return [
            'material_issue_id' => MaterialIssue::factory(),
            'batch_id' => Batch::factory(),
            'quantity' => fake()->randomFloat(3, 1, 100),
            'unit_cost' => fake()->randomFloat(2, 10, 5000),
            'position' => null,
        ];
    }
}

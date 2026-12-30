<?php

namespace Database\Factories;

use App\Models\JobType;
use App\Models\JobCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobType>
 */
class JobTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'job_category_id' => JobCategory::factory(),
            'name' => fake()->words(3, true),
            'flat_rate' => fake()->randomFloat(2, 10, 5000),
            'estimated_duration_minutes' => fake()->numberBetween(15, 240),
        ];
    }
}

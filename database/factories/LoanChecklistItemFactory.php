<?php

namespace Database\Factories;

use App\Models\LoanChecklistItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LoanChecklistItem> */
class LoanChecklistItemFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['name' => fake()->unique()->words(2, true), 'active' => true];
    }
}

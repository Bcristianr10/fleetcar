<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Company;
use App\Models\Stock;
use App\Models\Workshop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stock>
 */
class StockFactory extends Factory
{
    public function definition(): array
    {
        return [
            'batch_id' => Batch::factory(),
            'workshop_id' => Workshop::factory(),
            'company_id' => Company::factory(),
            'available_quantity' => fake()->randomFloat(3, 1, 100),
        ];
    }
}

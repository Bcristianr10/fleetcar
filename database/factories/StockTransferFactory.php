<?php

namespace Database\Factories;

use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockTransfer>
 */
class StockTransferFactory extends Factory
{
    public function definition(): array
    {
        return [
            'source_workshop_id' => Workshop::factory(),
            'destination_workshop_id' => Workshop::factory(),
            'user_id' => User::factory(),
            'date' => fake()->dateTimeBetween('-1 year'),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\StockTransfer;
use App\Models\StockTransferLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockTransferLine>
 */
class StockTransferLineFactory extends Factory
{
    public function definition(): array
    {
        return [
            'stock_transfer_id' => StockTransfer::factory(),
            'batch_id' => Batch::factory(),
            'quantity' => fake()->randomFloat(3, 1, 100),
        ];
    }
}

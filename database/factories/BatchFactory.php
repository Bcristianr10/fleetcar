<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrderLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'goods_receipt_id' => GoodsReceipt::factory(),
            'purchase_order_line_id' => fn (array $attributes) => PurchaseOrderLine::factory()->create([
                'purchase_order_id' => GoodsReceipt::find($attributes['goods_receipt_id'])->purchase_order_id,
            ]),
            'received_quantity' => fake()->randomFloat(3, 1, 100),
            'actual_unit_cost' => fake()->randomFloat(2, 10, 5000),
            'manufactured_on' => null,
            'expires_on' => fake()->dateTimeBetween('+1 month', '+2 years'),
        ];
    }
}

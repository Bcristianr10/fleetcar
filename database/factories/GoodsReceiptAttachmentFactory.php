<?php

namespace Database\Factories;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GoodsReceiptAttachment> */
class GoodsReceiptAttachmentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'goods_receipt_id' => GoodsReceipt::factory(),
            'file_url' => 'receipts/'.fake()->uuid().'.jpg',
            'disk' => 'local',
            'original_name' => null,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\ScanCodeTypeEnum;
use App\Models\Item;
use App\Models\ScanCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScanCode>
 */
class ScanCodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => ScanCodeTypeEnum::Item,
            'reference_id' => Item::factory(),
            'code' => fake()->unique()->ean13(),
            'active' => true,
        ];
    }
}

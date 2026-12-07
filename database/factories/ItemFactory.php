<?php

namespace Database\Factories;

use App\Enums\ItemTypeEnum;
use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'type' => ItemTypeEnum::Supply,
            'unit' => fake()->randomElement(['unit', 'liter', 'kg']),
            'lifespan_km' => null,
            'lifespan_days' => null,
            'warning_km' => null,
            'warning_days' => null,
        ];
    }

    public function part(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => ItemTypeEnum::Part,
            'lifespan_km' => 50000,
            'lifespan_days' => 365,
            'warning_km' => 2000,
            'warning_days' => 15,
        ]);
    }
}

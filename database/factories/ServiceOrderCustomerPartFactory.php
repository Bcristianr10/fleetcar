<?php

namespace Database\Factories;

use App\Models\ServiceOrder;
use App\Models\ServiceOrderCustomerPart;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ServiceOrderCustomerPart> */
class ServiceOrderCustomerPartFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'service_order_id' => ServiceOrder::factory(),
            'description' => fake()->words(3, true),
            'quantity' => fake()->randomFloat(3, 1, 20),
            'unit' => 'L',
            'registered_by_id' => User::factory(),
            'registered_at' => now(),
        ];
    }
}

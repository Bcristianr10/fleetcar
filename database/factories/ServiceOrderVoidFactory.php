<?php

namespace Database\Factories;

use App\Enums\VoidStatusEnum;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderVoid;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceOrderVoid>
 */
class ServiceOrderVoidFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_order_id' => ServiceOrder::factory(),
            'requested_by_id' => User::factory(),
            'authorized_by_id' => null,
            'reason' => fake()->sentence(),
            'status' => VoidStatusEnum::Requested,
            'requested_at' => fake()->dateTimeBetween('-1 year'),
            'resolved_at' => null,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\ApprovalStatusEnum;
use App\Models\OvertimeRequest;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OvertimeRequest>
 */
class OvertimeRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_order_id' => ServiceOrder::factory(),
            'user_id' => User::factory(),
            'started_at' => now()->subHours(2),
            'finished_at' => now(),
            'reason' => fake()->sentence(),
            'status' => ApprovalStatusEnum::Pending,
        ];
    }
}

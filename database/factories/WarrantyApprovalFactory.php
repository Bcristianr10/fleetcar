<?php

namespace Database\Factories;

use App\Enums\ApprovalStatusEnum;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WarrantyApproval;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WarrantyApproval>
 */
class WarrantyApprovalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'requested_by_id' => User::factory(),
            'status' => ApprovalStatusEnum::Pending,
            'reason' => fake()->sentence(),
            'requested_at' => now(),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\ReviewDecisionEnum;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ServiceOrderReview> */
class ServiceOrderReviewFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'service_order_id' => ServiceOrder::factory(),
            'user_id' => User::factory(),
            'decision' => ReviewDecisionEnum::Approved,
            'notes' => null,
            'created_at' => now(),
        ];
    }
}

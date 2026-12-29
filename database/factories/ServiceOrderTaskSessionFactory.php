<?php

namespace Database\Factories;

use App\Models\ServiceOrderLabor;
use App\Models\ServiceOrderTaskSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ServiceOrderTaskSession> */
class ServiceOrderTaskSessionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'service_order_labor_id' => ServiceOrderLabor::factory(),
            'user_id' => User::factory(),
            'started_at' => now()->subHour(),
            'ended_at' => null,
            'pause_reason' => null,
            'end_kind' => null,
        ];
    }
}

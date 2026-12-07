<?php

namespace Database\Factories;

use App\Enums\ServiceOrderStatusEnum;
use App\Models\Company;
use App\Models\ServiceOrder;
use App\Models\ServiceRequest;
use App\Models\Workshop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceOrder>
 */
class ServiceOrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_request_id' => ServiceRequest::factory(),
            'company_id' => Company::factory(),
            'workshop_id' => Workshop::factory(),
            'status' => ServiceOrderStatusEnum::Open,
            'started_at' => null,
            'finished_at' => null,
            'total_cost' => 0,
            'estimated_minutes' => fake()->numberBetween(30, 480),
            'net_minutes' => null,
            'diagnosis' => null,
            'notes' => null,
        ];
    }
}

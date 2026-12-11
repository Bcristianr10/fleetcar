<?php

namespace Database\Factories;

use App\Models\JobType;
use App\Models\MaintenancePlan;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenancePlan>
 */
class MaintenancePlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'job_type_id' => JobType::factory(),
            'interval_days' => 90,
            'next_due_on' => today()->addMonth(),
            'active' => true,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\AlertStatusEnum;
use App\Models\Alert;
use App\Models\AlertType;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alert>
 */
class AlertFactory extends Factory
{
    public function definition(): array
    {
        return [
            'alert_type_id' => AlertType::factory(),
            'entity' => 'vehicles',
            'entity_id' => Vehicle::factory(),
            'message' => fake()->sentence(),
            'due_on' => fake()->dateTimeBetween('+1 week', '+1 month'),
            'notify_on' => fake()->dateTimeBetween('now', '+1 week'),
            'status' => AlertStatusEnum::Scheduled,
            'created_on' => fake()->dateTimeBetween('-1 year'),
            'triggered_at' => null,
            'handled_at' => null,
            'handled_by' => null,
        ];
    }
}

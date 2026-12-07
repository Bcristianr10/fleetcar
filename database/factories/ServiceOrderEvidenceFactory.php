<?php

namespace Database\Factories;

use App\Enums\EvidenceTypeEnum;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderEvidence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceOrderEvidence>
 */
class ServiceOrderEvidenceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_order_id' => ServiceOrder::factory(),
            'type' => fake()->randomElement(EvidenceTypeEnum::cases()),
            'file_url' => fake()->url(),
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'device_date' => fake()->dateTimeBetween('-1 year'),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\CheckStageEnum;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderSignature;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceOrderSignature>
 */
class ServiceOrderSignatureFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_order_id' => ServiceOrder::factory(),
            'stage' => fake()->randomElement(CheckStageEnum::cases()),
            'signer_name' => fake()->name(),
            'signer_document' => fake()->numerify('##########'),
            'signature_url' => fake()->url(),
            'date' => fake()->dateTimeBetween('-1 year'),
        ];
    }
}

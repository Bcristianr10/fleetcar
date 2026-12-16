<?php

namespace Database\Factories;

use App\Models\AssetLoan;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetLoan>
 */
class AssetLoanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'registered_by_id' => User::factory(),
            'borrower_name' => fake()->company(),
            'out_on' => today(),
            'expected_return_on' => today()->addWeek(),
            'location' => fake()->address(),
            'departure_condition' => 'GOOD',
        ];
    }
}

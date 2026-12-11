<?php

namespace Database\Factories;

use App\Models\AssetLoan;
use App\Models\AssetLoanNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetLoanNote>
 */
class AssetLoanNoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_loan_id' => AssetLoan::factory(),
            'user_id' => User::factory(),
            'note' => fake()->sentence(),
            'date' => now(),
        ];
    }
}

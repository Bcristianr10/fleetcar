<?php

namespace Database\Factories;

use App\Enums\LoanPhotoStageEnum;
use App\Models\AssetLoan;
use App\Models\AssetLoanPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AssetLoanPhoto> */
class AssetLoanPhotoFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['asset_loan_id' => AssetLoan::factory(), 'stage' => LoanPhotoStageEnum::Departure, 'file_url' => 'asset-loans/'.fake()->uuid().'.jpg', 'disk' => 'local', 'original_name' => null];
    }
}

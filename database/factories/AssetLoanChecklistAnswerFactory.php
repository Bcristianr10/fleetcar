<?php

namespace Database\Factories;

use App\Models\AssetLoan;
use App\Models\AssetLoanChecklistAnswer;
use App\Models\LoanChecklistItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AssetLoanChecklistAnswer> */
class AssetLoanChecklistAnswerFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['asset_loan_id' => AssetLoan::factory(), 'loan_checklist_item_id' => LoanChecklistItem::factory(), 'condition' => 'GOOD', 'notes' => null];
    }
}

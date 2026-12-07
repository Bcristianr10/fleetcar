<?php

namespace Database\Factories;

use App\Enums\PurchaseOrderStatusEnum;
use App\Models\Company;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrder>
 */
class PurchaseOrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'supplier_id' => Supplier::factory(),
            'company_id' => Company::factory(),
            'workshop_id' => Workshop::factory(),
            'created_by' => User::factory(),
            'approved_by' => null,
            'status' => PurchaseOrderStatusEnum::PendingApproval,
            'rejection_reason' => null,
            'date' => fake()->dateTimeBetween('-1 year'),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\ExpenseStatusEnum;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderExternalExpense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceOrderExternalExpense>
 */
class ServiceOrderExternalExpenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_order_id' => ServiceOrder::factory(),
            'supplier_id' => null,
            'registered_by_id' => User::factory(),
            'resolved_by_id' => null,
            'description' => fake()->sentence(),
            'amount' => fake()->randomFloat(2, 10, 5000),
            'invoice_number' => fake()->bothify('INV-#####'),
            'file_url' => null,
            'status' => ExpenseStatusEnum::Pending,
            'rejection_reason' => null,
            'registered_at' => fake()->dateTimeBetween('-1 year'),
            'resolved_at' => null,
        ];
    }
}
